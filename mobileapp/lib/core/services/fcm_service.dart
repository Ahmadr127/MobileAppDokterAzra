import 'dart:async';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/foundation.dart';
import '../network/api_client.dart';

@pragma('vm:entry-point')
Future<void> firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    if (Firebase.apps.isEmpty) {
      await Firebase.initializeApp();
    }
  } catch (_) {}
}

class FcmService {
  static bool _initialized = false;
  static String? _currentToken;
  static StreamSubscription<String>? _tokenRefreshSub;
  static StreamSubscription<RemoteMessage>? _foregroundSub;

  final ApiClient api;

  const FcmService(this.api);

  static Future<void> initializeFirebase() async {
    if (_initialized) return;
    try {
      if (Firebase.apps.isEmpty) {
        await Firebase.initializeApp();
      }
      FirebaseMessaging.onBackgroundMessage(firebaseMessagingBackgroundHandler);
      _initialized = true;
    } catch (e) {
      debugPrint('FCM init skipped: $e');
    }
  }

  Future<void> registerDeviceToken() async {
    if (!_initialized || !api.hasToken) return;
    try {
      final messaging = FirebaseMessaging.instance;
      await messaging.requestPermission(
        alert: true,
        badge: true,
        sound: true,
      );

      await _tokenRefreshSub?.cancel();
      _tokenRefreshSub = messaging.onRegistered.listen((newToken) {
        if (newToken.isNotEmpty) {
          _currentToken = newToken;
          if (api.hasToken) {
            _sendTokenToServer(newToken);
          }
        }
      });

      await messaging.register();
    } catch (e) {
      debugPrint('FCM token registration skipped: $e');
    }
  }

  Future<void> unregisterDeviceToken() async {
    await _tokenRefreshSub?.cancel();
    _tokenRefreshSub = null;
    if (!_initialized || !api.hasToken) return;
    try {
      final token = _currentToken;
      if (token != null && token.isNotEmpty) {
        await api.delete('/device-tokens', body: {'fcm_token': token});
        _currentToken = null;
      }
    } catch (e) {
      debugPrint('FCM unregister skipped: $e');
    }
  }

  static void listenForegroundMessages(void Function(RemoteMessage message) onMessage) {
    if (!_initialized) return;
    _foregroundSub?.cancel();
    _foregroundSub = FirebaseMessaging.onMessage.listen(onMessage);
  }

  static void disposeListeners() {
    _tokenRefreshSub?.cancel();
    _tokenRefreshSub = null;
    _foregroundSub?.cancel();
    _foregroundSub = null;
  }

  Future<void> _sendTokenToServer(String token) async {
    final platform = kIsWeb
        ? 'web'
        : (defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android');
    await api.post('/device-tokens', body: {
      'fcm_token': token,
      'platform': platform,
    });
  }
}
