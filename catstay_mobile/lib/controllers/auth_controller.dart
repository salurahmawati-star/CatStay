import 'package:get/get.dart';

import '../services/api_service.dart';
import '../services/storage_service.dart';
import 'profile_controller.dart';
import 'cat_controller.dart';
import 'booking_controller.dart';
import 'notification_controller.dart';

class AuthController extends GetxController {
  final isLoading = false.obs;
  final isLoggedIn = false.obs;

  final user = <String, dynamic>{}.obs;

  // ==========================================
  // LOGIN
  // ==========================================

  Future<bool> login({required String email, required String password}) async {
    if (isLoading.value) return false;

    try {
      isLoading.value = true;

      final response = await ApiService.post('/login', {
        'email': email.trim(),
        'password': password,
      }, authenticated: false);

      final token = response['token'];

      if (token is! String || token.isEmpty) {
        throw ApiException('Token login tidak tersedia.');
      }

      final userData = response['data'];

      if (userData is! Map<String, dynamic>) {
        throw ApiException('Data pengguna tidak tersedia.');
      }

      if (userData['role'] != 'customer') {
        try {
          await StorageService.saveToken(token);
          await ApiService.post('/logout', {});
        } finally {
          await StorageService.deleteToken();
        }

        throw ApiException('Aplikasi ini khusus pelanggan CatStay.');
      }

      await StorageService.saveToken(token);

      user.assignAll(userData);
      isLoggedIn.value = true;

      return true;
    } catch (error) {
      Get.snackbar(
        'Login Gagal',
        error.toString(),
        snackPosition: SnackPosition.BOTTOM,
      );

      return false;
    } finally {
      isLoading.value = false;
    }
  }

  // ==========================================
  // REGISTRASI
  // ==========================================

  Future<bool> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
  }) async {
    if (isLoading.value) return false;

    try {
      isLoading.value = true;

      await ApiService.post('/register', {
        'name': name.trim(),
        'email': email.trim(),
        'phone': phone.trim(),
        'password': password,
        'password_confirmation': passwordConfirmation,
      }, authenticated: false);

      Get.snackbar(
        'Registrasi Berhasil',
        'Silakan login menggunakan akun kamu.',
        snackPosition: SnackPosition.BOTTOM,
      );

      return true;
    } catch (error) {
      Get.snackbar(
        'Registrasi Gagal',
        error.toString(),
        snackPosition: SnackPosition.BOTTOM,
      );

      return false;
    } finally {
      isLoading.value = false;
    }
  }

  // ==========================================
  // MEMERIKSA SESI LOGIN
  // ==========================================

  Future<bool> checkSession() async {
    try {
      final hasToken = await StorageService.hasToken();

      if (!hasToken) {
        user.clear();
        isLoggedIn.value = false;
        return false;
      }

      final response = await ApiService.get('/profile');

      final userData = response['data'];

      if (userData is Map<String, dynamic> && userData['role'] == 'customer') {
        user.assignAll(userData);
        isLoggedIn.value = true;

        return true;
      }

      await StorageService.deleteToken();

      user.clear();
      isLoggedIn.value = false;

      return false;
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        await StorageService.deleteToken();
      }

      user.clear();
      isLoggedIn.value = false;

      return false;
    } catch (_) {
      user.clear();
      isLoggedIn.value = false;

      return false;
    }
  }

  // ==========================================
  // LOGOUT
  // ==========================================

  Future<void> clearSession() async {
    await StorageService.deleteToken();
    user.clear();
    isLoggedIn.value = false;
    if (Get.isRegistered<ProfileController>()) {
      Get.delete<ProfileController>(force: true);
    }
    if (Get.isRegistered<CatController>()) {
      Get.delete<CatController>(force: true);
    }
    if (Get.isRegistered<BookingController>()) {
      Get.delete<BookingController>(force: true);
    }
    if (Get.isRegistered<NotificationController>()) {
      Get.delete<NotificationController>(force: true);
    }
  }

  Future<void> logout() async {
    try {
      isLoading.value = true;

      await ApiService.post('/logout', {});
    } catch (_) {
      // Sesi lokal tetap dihapus jika server
      // sedang tidak dapat diakses.
    } finally {
      try {
        await clearSession();
      } finally {
        isLoading.value = false;
      }
    }
  }
}
