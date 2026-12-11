import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'storage_service.dart';
import 'api_service.dart';

class CatPhotoService {
  static Future<void> upload(String id, String path) async {
    final token = await StorageService.getToken();
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${ApiConfig.baseUrl}/cats/$id/photo'),
    );
    request.headers.addAll({
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
    });
    request.files.add(await http.MultipartFile.fromPath('file', path));
    final response = await http.Response.fromStream(
      await request.send().timeout(ApiConfig.timeout),
    ).timeout(ApiConfig.timeout);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw ApiException(
        'Data kucing tersimpan, tetapi foto gagal diunggah: ${jsonDecode(response.body)['message']}',
      );
    }
  }
}
