import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'storage_service.dart';

class ApiException implements Exception {
  final String message;
  final int? statusCode;
  final Map<String, dynamic>? errors;

  ApiException(this.message, {this.statusCode, this.errors});

  @override
  String toString() => message;
}

class ApiService {
  static Future<Map<String, String>> _headers({
    bool authenticated = true,
  }) async {
    final headers = <String, String>{
      'Accept': 'application/json',
      'Content-Type': 'application/json',
    };

    if (authenticated) {
      final token = await StorageService.getToken();

      if (token != null && token.isNotEmpty) {
        headers['Authorization'] = 'Bearer $token';
      }
    }

    return headers;
  }

  static Uri _uri(String endpoint) {
    final path = endpoint.startsWith('/') ? endpoint : '/$endpoint';

    return Uri.parse('${ApiConfig.baseUrl}$path');
  }

  static Future<Map<String, dynamic>> _handleResponse(
    http.Response response,
  ) async {
    Map<String, dynamic> data = {};

    try {
      final decoded = jsonDecode(utf8.decode(response.bodyBytes));

      if (decoded is Map<String, dynamic>) {
        data = decoded;
      }
    } catch (_) {
      throw ApiException(
        'Respons server tidak valid.',
        statusCode: response.statusCode,
      );
    }

    if (response.statusCode >= 200 &&
        response.statusCode < 300 &&
        data['success'] != false) {
      return data;
    }

    String message =
        data['message']?.toString() ?? 'Terjadi kesalahan pada server.';

    final errors = data['errors'];

    if (errors is Map<String, dynamic> && errors.isNotEmpty) {
      final firstError = errors.values.first;

      if (firstError is List && firstError.isNotEmpty) {
        message = firstError.first.toString();
      }
    }

    if (response.statusCode == 401) {
      message =
          data['message']?.toString() ??
          'Sesi telah berakhir. Silakan login kembali.';
    }

    throw ApiException(
      message,
      statusCode: response.statusCode,
      errors: errors is Map<String, dynamic> ? errors : null,
    );
  }

  static Future<Map<String, dynamic>> _request(
    Future<http.Response> Function() request,
  ) async {
    try {
      final response = await request().timeout(ApiConfig.timeout);

      return await _handleResponse(response);
    } on TimeoutException {
      throw ApiException('Koneksi terlalu lama. Silakan coba kembali.');
    } on http.ClientException {
      throw ApiException('Tidak dapat terhubung ke server CatStay.');
    }
  }

  // GET
  static Future<Map<String, dynamic>> get(
    String endpoint, {
    bool authenticated = true,
  }) async {
    final headers = await _headers(authenticated: authenticated);

    return _request(() => http.get(_uri(endpoint), headers: headers));
  }

  // POST
  static Future<Map<String, dynamic>> post(
    String endpoint,
    Map<String, dynamic> body, {
    bool authenticated = true,
  }) async {
    final headers = await _headers(authenticated: authenticated);

    return _request(
      () => http.post(_uri(endpoint), headers: headers, body: jsonEncode(body)),
    );
  }

  // PUT
  static Future<Map<String, dynamic>> put(
    String endpoint,
    Map<String, dynamic> body,
  ) async {
    final headers = await _headers();

    return _request(
      () => http.put(_uri(endpoint), headers: headers, body: jsonEncode(body)),
    );
  }

  // PATCH
  static Future<Map<String, dynamic>> patch(
    String endpoint,
    Map<String, dynamic> body,
  ) async {
    final headers = await _headers();

    return _request(
      () =>
          http.patch(_uri(endpoint), headers: headers, body: jsonEncode(body)),
    );
  }

  // DELETE
  static Future<Map<String, dynamic>> delete(String endpoint) async {
    final headers = await _headers();

    return _request(() => http.delete(_uri(endpoint), headers: headers));
  }

  // HEALTH CHECK
  static Future<bool> checkConnection() async {
    try {
      final response = await http
          .get(Uri.parse(ApiConfig.healthUrl))
          .timeout(ApiConfig.timeout);

      return response.statusCode == 200;
    } catch (_) {
      return false;
    }
  }
}
