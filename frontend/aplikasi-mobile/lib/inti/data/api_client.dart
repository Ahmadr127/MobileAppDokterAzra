import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

class ApiException implements Exception {
  final int statusCode;
  final String message;

  ApiException(this.statusCode, this.message);

  @override
  String toString() => message;
}

class ApiClient {
  static final ApiClient _instance = ApiClient._internal();
  factory ApiClient() => _instance;
  ApiClient._internal();

  /// Override saat build/run via: --dart-define=API_BASE_URL=http://127.0.0.1:8000/api/v1
  static const String baseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000/api/v1',
  );

  static const String _tokenStorageKey = 'azra_auth_token';

  String? _token;

  String? get token => _token;
  bool get isAuthenticated => _token != null && _token!.isNotEmpty;

  void setToken(String? token) {
    _token = token;
  }

  Future<void> loadStoredToken() async {
    final prefs = await SharedPreferences.getInstance();
    final saved = prefs.getString(_tokenStorageKey);
    _token = (saved != null && saved.isNotEmpty) ? saved : null;
  }

  Future<void> _persistToken(String? token) async {
    final prefs = await SharedPreferences.getInstance();
    if (token == null || token.isEmpty) {
      await prefs.remove(_tokenStorageKey);
    } else {
      await prefs.setString(_tokenStorageKey, token);
    }
  }

  Future<void> clearStoredToken() async {
    _token = null;
    await _persistToken(null);
  }

  Map<String, String> _headers({bool jsonContent = true}) {
    final headers = <String, String>{
      'Accept': 'application/json',
    };
    if (jsonContent) {
      headers['Content-Type'] = 'application/json';
    }
    if (_token != null && _token!.isNotEmpty) {
      headers['Authorization'] = 'Bearer $_token';
    }
    return headers;
  }

  Future<Map<String, dynamic>> login(String login, String password) async {
    final uri = Uri.parse('$baseUrl/auth/login');
    final response = await http
        .post(
          uri,
          headers: _headers(),
          body: jsonEncode({'login': login, 'password': password}),
        )
        .timeout(const Duration(seconds: 10));

    final body = _decode(response);
    if (response.statusCode != 200 || body['success'] != true) {
      throw ApiException(
        response.statusCode,
        (body['message'] ?? 'Username atau kata sandi tidak sesuai.').toString(),
      );
    }

    _token = body['token']?.toString();
    await _persistToken(_token);
    return body;
  }

  Future<void> logout() async {
    if (!isAuthenticated) {
      await clearStoredToken();
      return;
    }
    try {
      await http
          .post(Uri.parse('$baseUrl/auth/logout'), headers: _headers())
          .timeout(const Duration(seconds: 5));
    } catch (_) {
      // Tetap bersihkan token lokal meskipun jaringan sedang offline
    } finally {
      await clearStoredToken();
    }
  }

  Future<Map<String, dynamic>> getJson(String path) async {
    final response = await http
        .get(Uri.parse('$baseUrl$path'), headers: _headers())
        .timeout(const Duration(seconds: 10));

    final body = _decode(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        response.statusCode,
        (body['message'] ?? 'Gagal memuat data dari server.').toString(),
      );
    }
    return body;
  }

  Future<Map<String, dynamic>> postJson(String path, [Map<String, dynamic>? data]) async {
    final response = await http
        .post(
          Uri.parse('$baseUrl$path'),
          headers: _headers(),
          body: data != null ? jsonEncode(data) : null,
        )
        .timeout(const Duration(seconds: 10));

    final body = _decode(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        response.statusCode,
        _extractErrorMessage(body, 'Gagal memproses permintaan.'),
      );
    }
    return body;
  }

  Future<Map<String, dynamic>> patchJson(String path, [Map<String, dynamic>? data]) async {
    final response = await http
        .patch(
          Uri.parse('$baseUrl$path'),
          headers: _headers(),
          body: data != null ? jsonEncode(data) : null,
        )
        .timeout(const Duration(seconds: 10));

    final body = _decode(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        response.statusCode,
        _extractErrorMessage(body, 'Gagal memperbarui data.'),
      );
    }
    return body;
  }

  String _extractErrorMessage(Map<String, dynamic> body, String fallback) {
    if (body['errors'] is Map && (body['errors'] as Map).isNotEmpty) {
      final firstError = (body['errors'] as Map).values.first;
      if (firstError is List && firstError.isNotEmpty) {
        return firstError.first.toString();
      }
    }
    return (body['message'] ?? fallback).toString();
  }

  Future<Map<String, dynamic>> deleteJson(String path) async {
    final response = await http
        .delete(Uri.parse('$baseUrl$path'), headers: _headers())
        .timeout(const Duration(seconds: 10));

    final body = _decode(response);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        response.statusCode,
        (body['message'] ?? 'Gagal menghapus data.').toString(),
      );
    }
    return body;
  }

  Future<Map<String, dynamic>> submitLeaveMultipart({
    required String startDate,
    required String endDate,
    required String leaveReasonCategory,
    String? customLeaveReason,
    required int poliReplacementDoctorId,
    required int igdVisiteReplacementDoctorId,
    required List<int> attachmentBytes,
    required String attachmentFilename,
  }) async {
    final request = http.MultipartRequest('POST', Uri.parse('$baseUrl/leaves'));
    request.headers.addAll(_headers(jsonContent: false));
    request.fields['start_date'] = startDate;
    request.fields['end_date'] = endDate;
    request.fields['leave_reason_category'] = leaveReasonCategory;
    if (customLeaveReason != null && customLeaveReason.isNotEmpty) {
      request.fields['custom_leave_reason'] = customLeaveReason;
    }
    request.fields['poli_replacement_doctor_id'] = poliReplacementDoctorId.toString();
    request.fields['igd_visite_replacement_doctor_id'] = igdVisiteReplacementDoctorId.toString();
    request.files.add(
      http.MultipartFile.fromBytes(
        'attachment',
        attachmentBytes,
        filename: attachmentFilename,
      ),
    );

    final streamed = await request.send().timeout(const Duration(seconds: 15));
    final response = await http.Response.fromStream(streamed);
    final body = _decode(response);

    if (response.statusCode < 200 || response.statusCode >= 300) {
      String message = (body['message'] ?? 'Gagal mengirim pengajuan cuti.').toString();
      if (body['errors'] is Map && (body['errors'] as Map).isNotEmpty) {
        final firstError = (body['errors'] as Map).values.first;
        if (firstError is List && firstError.isNotEmpty) {
          message = firstError.first.toString();
        }
      }
      throw ApiException(response.statusCode, message);
    }

    return body;
  }

  Map<String, dynamic> _decode(http.Response response) {
    try {
      final parsed = jsonDecode(response.body);
      if (parsed is Map<String, dynamic>) return parsed;
    } catch (_) {}
    return {'message': 'Respons server tidak valid (${response.statusCode}).'};
  }
}
