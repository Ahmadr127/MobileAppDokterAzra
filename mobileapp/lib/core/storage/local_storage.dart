import 'package:flutter/services.dart';

class LocalStorage {
  static const MethodChannel _channel = MethodChannel('id.co.rsazra.dokter_azra/storage');
  static final Map<String, String> _memoryFallback = {};

  static Future<String?> getString(String key) async {
    try {
      return await _channel.invokeMethod<String>('get', {'key': key});
    } catch (_) {
      return _memoryFallback[key];
    }
  }

  static Future<void> setString(String key, String value) async {
    _memoryFallback[key] = value;
    try {
      await _channel.invokeMethod('set', {'key': key, 'value': value});
    } catch (_) {
      // Fallback in-memory for widget tests / non-Android hosts
    }
  }

  static Future<void> remove(String key) async {
    _memoryFallback.remove(key);
    try {
      await _channel.invokeMethod('remove', {'key': key});
    } catch (_) {
      // Fallback in-memory
    }
  }
}
