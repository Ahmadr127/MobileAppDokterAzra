import 'dart:convert';
import 'dart:io';

import 'package:flutter/services.dart';
import '../constants/api_config.dart';
import '../storage/local_storage.dart';

class ApiException implements Exception {
  final int statusCode;
  final String message;

  ApiException(this.statusCode, this.message);

  @override
  String toString() => message;
}

class ApiClient {
  static const String _tokenKey = 'auth_token';
  static const String _baseUrlKey = 'api_base_url';

  String? _token;
  String _baseUrl = ApiConfig.defaultBaseUrl;

  Future<void> init() async {
    _token = await LocalStorage.getString(_tokenKey);
    final savedUrl = await LocalStorage.getString(_baseUrlKey);
    if (savedUrl != null && savedUrl.trim().isNotEmpty) {
      _baseUrl = savedUrl.trim();
    }
  }

  String get baseUrl => _baseUrl;
  String get webRootUrl => _baseUrl.replaceFirst(RegExp(r'/api/v1/?$'), '');
  bool get hasToken => _token != null && _token!.isNotEmpty;

  static const MethodChannel _launcherChannel = MethodChannel('id.co.rsazra.dokter_azra/launcher');

  Future<void> openExternalUrl(String url) async {
    await _launcherChannel.invokeMethod('openUrl', {'url': url});
  }

  Future<void> setBaseUrl(String url) async {
    final cleaned = url.trim().replaceAll(RegExp(r'/+$'), '');
    _baseUrl = cleaned;
    await LocalStorage.setString(_baseUrlKey, cleaned);
  }

  Future<void> setToken(String token) async {
    _token = token;
    await LocalStorage.setString(_tokenKey, token);
  }

  Future<void> clearToken() async {
    _token = null;
    await LocalStorage.remove(_tokenKey);
  }

  Future<Map<String, dynamic>> get(String path, {Map<String, String>? query}) async {
    return _request('GET', path, query: query);
  }

  Future<Map<String, dynamic>> post(String path, {Map<String, dynamic>? body}) async {
    return _request('POST', path, body: body);
  }

  Future<Map<String, dynamic>> put(String path, {Map<String, dynamic>? body}) async {
    return _request('PUT', path, body: body);
  }

  Future<Map<String, dynamic>> patch(String path, {Map<String, dynamic>? body}) async {
    return _request('PATCH', path, body: body);
  }

  Future<Map<String, dynamic>> delete(String path, {Map<String, dynamic>? body}) async {
    return _request('DELETE', path, body: body);
  }

  Future<Map<String, dynamic>> _request(
    String method,
    String path, {
    Map<String, String>? query,
    Map<String, dynamic>? body,
  }) async {
    final baseUri = Uri.parse('$_baseUrl$path');
    final uri = query != null && query.isNotEmpty
        ? baseUri.replace(queryParameters: query)
        : baseUri;

    final client = HttpClient();
    client.connectionTimeout = const Duration(seconds: 12);

    try {
      final req = await client.openUrl(method, uri);
      req.headers.set(HttpHeaders.acceptHeader, 'application/json');
      req.headers.set(HttpHeaders.contentTypeHeader, 'application/json; charset=utf-8');
      if (_token != null && _token!.isNotEmpty) {
        req.headers.set(HttpHeaders.authorizationHeader, 'Bearer $_token');
      }
      if (body != null) {
        req.add(utf8.encode(jsonEncode(body)));
      }

      final res = await req.close();
      final raw = await res.transform(utf8.decoder).join();
      dynamic decoded = <String, dynamic>{};
      if (raw.isNotEmpty) {
        try {
          decoded = jsonDecode(raw);
        } on FormatException {
          throw ApiException(
            res.statusCode,
            'Respons server tidak valid (HTTP ${res.statusCode}). Pastikan URL server benar.',
          );
        }
      }
      final map = decoded is Map<String, dynamic>
          ? decoded
          : <String, dynamic>{'data': decoded};

      if (res.statusCode >= 200 && res.statusCode < 300) {
        return map;
      }

      String message = map['message']?.toString() ?? 'Permintaan gagal (${res.statusCode}).';
      if (map['errors'] is Map) {
        final errors = map['errors'] as Map;
        if (errors.isNotEmpty) {
          final firstVal = errors.values.first;
          if (firstVal is List && firstVal.isNotEmpty) {
            message = firstVal.first.toString();
          }
        }
      }
      throw ApiException(res.statusCode, message);
    } on SocketException {
      throw ApiException(0, 'Tidak dapat terhubung ke server ($_baseUrl). Pastikan Laravel aktif.');
    } finally {
      client.close(force: true);
    }
  }
}
