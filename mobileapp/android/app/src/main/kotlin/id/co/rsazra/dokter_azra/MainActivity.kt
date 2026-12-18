package id.co.rsazra.dokter_azra

import android.content.Context
import android.content.Intent
import android.net.Uri
import android.os.Build
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.util.Base64
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.security.KeyStore
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec

class MainActivity : FlutterActivity() {
    private val storageChannel = "id.co.rsazra.dokter_azra/storage"
    private val launcherChannel = "id.co.rsazra.dokter_azra/launcher"
    private val keyAlias = "dokter_azra_storage_key"
    private val encPrefix = "enc:v1:"

    private fun getOrCreateKey(): SecretKey? {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M) return null
        val keyStore = KeyStore.getInstance("AndroidKeyStore").apply { load(null) }
        val existing = keyStore.getKey(keyAlias, null) as? SecretKey
        if (existing != null) return existing

        val generator = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, "AndroidKeyStore")
        val spec = KeyGenParameterSpec.Builder(
            keyAlias,
            KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT
        )
            .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
            .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
            .setKeySize(256)
            .build()
        generator.init(spec)
        return generator.generateKey()
    }

    private fun encryptValue(plain: String): String {
        return try {
            val key = getOrCreateKey() ?: return plain
            val cipher = Cipher.getInstance("AES/GCM/NoPadding")
            cipher.init(Cipher.ENCRYPT_MODE, key)
            val iv = cipher.iv
            val cipherBytes = cipher.doFinal(plain.toByteArray(Charsets.UTF_8))
            val combined = ByteArray(iv.size + cipherBytes.size)
            System.arraycopy(iv, 0, combined, 0, iv.size)
            System.arraycopy(cipherBytes, 0, combined, iv.size, cipherBytes.size)
            encPrefix + Base64.encodeToString(combined, Base64.NO_WRAP)
        } catch (_: Exception) {
            plain
        }
    }

    private fun decryptValue(stored: String?): String? {
        if (stored == null) return null
        if (!stored.startsWith(encPrefix)) return stored
        return try {
            val key = getOrCreateKey() ?: return null
            val raw = Base64.decode(stored.removePrefix(encPrefix), Base64.NO_WRAP)
            if (raw.size <= 12) return null
            val iv = raw.copyOfRange(0, 12)
            val cipherBytes = raw.copyOfRange(12, raw.size)
            val cipher = Cipher.getInstance("AES/GCM/NoPadding")
            cipher.init(Cipher.DECRYPT_MODE, key, GCMParameterSpec(128, iv))
            String(cipher.doFinal(cipherBytes), Charsets.UTF_8)
        } catch (_: Exception) {
            null
        }
    }

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, storageChannel)
            .setMethodCallHandler { call, result ->
                val prefs = getSharedPreferences("dokter_azra_prefs", Context.MODE_PRIVATE)
                when (call.method) {
                    "get" -> {
                        val key = call.argument<String>("key")
                        val raw = if (key != null) prefs.getString(key, null) else null
                        result.success(if (key == "auth_token") decryptValue(raw) else raw)
                    }
                    "set" -> {
                        val key = call.argument<String>("key")
                        val value = call.argument<String>("value")
                        if (key != null) {
                            if (value == null) {
                                prefs.edit().remove(key).apply()
                            } else {
                                val toStore = if (key == "auth_token") encryptValue(value) else value
                                prefs.edit().putString(key, toStore).apply()
                            }
                        }
                        result.success(true)
                    }
                    "remove" -> {
                        val key = call.argument<String>("key")
                        if (key != null) {
                            prefs.edit().remove(key).apply()
                        }
                        result.success(true)
                    }
                    else -> result.notImplemented()
                }
            }

        MethodChannel(flutterEngine.dartExecutor.binaryMessenger, launcherChannel)
            .setMethodCallHandler { call, result ->
                if (call.method == "openUrl") {
                    val url = call.argument<String>("url")
                    val uri = url?.let { Uri.parse(it) }
                    val scheme = uri?.scheme?.lowercase()
                    if (uri != null && (scheme == "http" || scheme == "https")) {
                        val intent = Intent(Intent.ACTION_VIEW, uri)
                        startActivity(intent)
                        result.success(true)
                    } else {
                        result.error("INVALID_URL", "Only http/https URLs are allowed", null)
                    }
                } else {
                    result.notImplemented()
                }
            }
    }
}
