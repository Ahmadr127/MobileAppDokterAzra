import '../../../core/network/api_client.dart';
import '../../../core/services/fcm_service.dart';
import '../models/app_models.dart';

class AuthService {
  final ApiClient api;

  const AuthService(this.api);

  Future<UserProfile> fetchCurrentUser() async {
    final res = await api.get('/auth/me');
    final userMap = res['user'] as Map<String, dynamic>;
    return UserProfile.fromJson(userMap);
  }

  Future<UserProfile> login({required String username, required String password}) async {
    final res = await api.post('/auth/login', body: {
      'username': username.trim(),
      'password': password,
    });
    final token = res['token']?.toString() ?? '';
    final userMap = res['user'] as Map<String, dynamic>;
    await api.setToken(token);
    return UserProfile.fromJson(userMap);
  }

  /// Tukar access_token SSO menjadi Sanctum token lokal DokterAzra.
  Future<UserProfile> loginWithSsoToken({
    required String ssoAccessToken,
    String deviceName = 'android-dokter-azra-sso',
  }) async {
    final res = await api.post('/auth/sso-login', body: {
      'access_token': ssoAccessToken,
      'device_name': deviceName,
    });
    final token = res['token']?.toString()
        ?? (res['data'] is Map ? (res['data'] as Map)['access_token']?.toString() : null)
        ?? '';
    final userMap = (res['user'] ?? (res['data'] is Map ? (res['data'] as Map)['user'] : null))
        as Map<String, dynamic>;
    await api.setToken(token);
    return UserProfile.fromJson(userMap);
  }

  Future<void> logout() async {
    await FcmService(api).unregisterDeviceToken();
    try {
      await api.post('/auth/logout');
    } catch (_) {}
    await api.clearToken();
  }
}
