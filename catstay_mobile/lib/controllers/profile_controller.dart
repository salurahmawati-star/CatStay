import 'package:get/get.dart';
import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;

import 'dart:typed_data';

import '../services/api_service.dart';
import '../services/storage_service.dart';
import '../config/api_config.dart';
import 'auth_controller.dart';

class ProfileController extends GetxController {
  final photo = Rxn<Uint8List>();
  final name = 'Pengguna CatStay'.obs;
  final email = ''.obs;
  final phone = ''.obs;
  final address = ''.obs;

  static void syncFromUser(Map<String, dynamic> data) {
    final profile = Get.isRegistered<ProfileController>()
        ? Get.find<ProfileController>()
        : Get.put(ProfileController(), permanent: true);
    profile.updateProfile(
      newName: data['name']?.toString() ?? 'Pengguna CatStay',
      newEmail: data['email']?.toString() ?? '',
      newPhone: data['phone']?.toString() ?? '',
      newAddress: data['address']?.toString() ?? '',
    );
  }

  Future<void> loadProfile() async {
    final token = await StorageService.getToken();
    final response = await ApiService.get('/profile');
    if (isClosed || token != await StorageService.getToken()) return;
    final data = Map<String, dynamic>.from(response['data'] as Map);
    applyUser(data);
    await loadPhoto(data);
  }

  void applyUser(Map<String, dynamic> data) {
    if (isClosed) return;
    Get.find<AuthController>().user.assignAll(data);
    syncFromUser(data);
  }

  Future<void> loadPhoto(Map<String, dynamic> data) async {
    if (isClosed) return;
    if (data['photo'] == null || data['photo'].toString().isEmpty) {
      photo.value = null;
      return;
    }
    final token = await StorageService.getToken();
    if (token == null) return;
    try {
      final response = await http
          .get(
            Uri.parse('${ApiConfig.baseUrl}/profile/photo'),
            headers: {'Authorization': 'Bearer $token'},
          )
          .timeout(ApiConfig.timeout);
      if (!isClosed && token == await StorageService.getToken()) {
        photo.value = response.statusCode == 200 ? response.bodyBytes : null;
      }
    } catch (_) {
      if (!isClosed) photo.value = null;
    }
  }

  Future<void> saveRemote(Map<String, dynamic> data) async {
    final response = await ApiService.put('/profile', data);
    applyUser(Map<String, dynamic>.from(response['data'] as Map));
  }

  Future<void> uploadPhoto(String path) async {
    final token = await StorageService.getToken();
    if (token == null) throw ApiException('Silakan login kembali.');
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${ApiConfig.baseUrl}/profile/photo'),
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
      throw ApiException('Upload foto gagal (${response.statusCode}).');
    }
    await loadProfile();
  }

  Widget avatar(double size) => Obx(() {
    final bytes = photo.value;
    return bytes == null
        ? Icon(Icons.person_outline, size: size, color: const Color(0xFFD77F7F))
        : ClipOval(
            child: Image.memory(
              bytes,
              width: double.infinity,
              height: double.infinity,
              fit: BoxFit.cover,
              errorBuilder: (_, error, stack) =>
                  Icon(Icons.person_outline, size: size),
            ),
          );
  });

  // Memperbarui data profil
  void updateProfile({
    required String newName,
    required String newEmail,
    required String newPhone,
    required String newAddress,
  }) {
    name.value = newName;
    email.value = newEmail;
    phone.value = newPhone;
    address.value = newAddress;
  }
}
