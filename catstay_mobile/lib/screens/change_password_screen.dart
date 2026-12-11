import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';

import '../theme/app_theme.dart';
import '../controllers/auth_controller.dart';
import '../services/api_service.dart';
import 'login_screen.dart';

class ChangePasswordScreen extends StatefulWidget {
  const ChangePasswordScreen({super.key});

  @override
  State<ChangePasswordScreen> createState() => _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends State<ChangePasswordScreen> {
  final formKey = GlobalKey<FormState>();

  final oldPasswordController = TextEditingController();
  final newPasswordController = TextEditingController();
  final confirmPasswordController = TextEditingController();

  bool hideOldPassword = true;
  bool hideNewPassword = true;
  bool hideConfirmPassword = true;

  @override
  void dispose() {
    oldPasswordController.dispose();
    newPasswordController.dispose();
    confirmPasswordController.dispose();
    super.dispose();
  }

  // Label input
  Widget inputLabel(String label) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Text(
        label,
        style: GoogleFonts.poppins(
          fontSize: 14,
          fontWeight: FontWeight.w500,
          color: AppTheme.brown,
        ),
      ),
    );
  }

  // Desain input kata sandi
  InputDecoration passwordDecoration(
    String hint,
    bool isHidden,
    VoidCallback onToggle,
  ) {
    return InputDecoration(
      hintText: hint,
      hintStyle: GoogleFonts.poppins(
        fontSize: 13,
        color: AppTheme.brown.withValues(alpha: 0.5),
      ),
      prefixIcon: const Icon(Icons.lock_outline, color: AppTheme.primary),
      suffixIcon: IconButton(
        onPressed: onToggle,
        icon: Icon(
          isHidden ? Icons.visibility_off_outlined : Icons.visibility_outlined,
          color: AppTheme.brown,
        ),
      ),
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.all(16),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: AppTheme.border),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: AppTheme.border),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: AppTheme.primary, width: 1.5),
      ),
    );
  }

  // Perubahan kata sandi melalui API
  bool busy = false;
  Future<void> changePassword() async {
    if (busy || !formKey.currentState!.validate()) return;
    setState(() => busy = true);
    try {
      await ApiService.put('/change-password', {
        'current_password': oldPasswordController.text,
        'password': newPasswordController.text,
        'password_confirmation': confirmPasswordController.text,
      });
      await Get.find<AuthController>().clearSession();
      Get.offAll(() => const LoginScreen());
      Get.snackbar('Berhasil', 'Kata sandi diubah. Silakan login kembali.');
    } catch (e) {
      if (mounted) Get.snackbar('Gagal', e.toString());
    } finally {
      if (mounted) setState(() => busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.background,

      appBar: AppBar(
        centerTitle: true,
        surfaceTintColor: Colors.transparent,
        title: Text(
          'Ubah Kata Sandi',
          style: GoogleFonts.poppins(
            fontSize: 18,
            fontWeight: FontWeight.w600,
            color: AppTheme.brown,
          ),
        ),
      ),

      body: SafeArea(
        child: SingleChildScrollView(
          padding: const EdgeInsets.all(20),
          child: Form(
            key: formKey,
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Ikon keamanan
                Center(
                  child: Container(
                    width: 110,
                    height: 110,
                    decoration: const BoxDecoration(
                      color: AppTheme.peach,
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.lock_reset,
                      size: 60,
                      color: AppTheme.primary,
                    ),
                  ),
                ),

                const SizedBox(height: 26),

                Text(
                  'Keamanan Akun',
                  style: GoogleFonts.poppins(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.brown,
                  ),
                ),

                const SizedBox(height: 8),

                Text(
                  'Perbarui kata sandi untuk menjaga '
                  'keamanan akun CatStay kamu.',
                  style: GoogleFonts.poppins(
                    fontSize: 13,
                    color: AppTheme.brown,
                    height: 1.6,
                  ),
                ),

                const SizedBox(height: 28),

                // Kata sandi lama
                inputLabel('Kata Sandi Lama'),

                TextFormField(
                  controller: oldPasswordController,
                  obscureText: hideOldPassword,
                  autocorrect: false,
                  enableSuggestions: false,
                  decoration: passwordDecoration(
                    'Masukkan kata sandi lama',
                    hideOldPassword,
                    () {
                      setState(() {
                        hideOldPassword = !hideOldPassword;
                      });
                    },
                  ),
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Kata sandi lama wajib diisi';
                    }

                    return null;
                  },
                ),

                const SizedBox(height: 20),

                // Kata sandi baru
                inputLabel('Kata Sandi Baru'),

                TextFormField(
                  controller: newPasswordController,
                  obscureText: hideNewPassword,
                  autocorrect: false,
                  enableSuggestions: false,
                  decoration: passwordDecoration(
                    'Masukkan kata sandi baru',
                    hideNewPassword,
                    () {
                      setState(() {
                        hideNewPassword = !hideNewPassword;
                      });
                    },
                  ),
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Kata sandi baru wajib diisi';
                    }

                    if (value.length < 8) {
                      return 'Minimal 8 karakter';
                    }

                    if (value == oldPasswordController.text) {
                      return 'Kata sandi baru harus berbeda';
                    }

                    return null;
                  },
                ),

                const SizedBox(height: 20),

                // Konfirmasi kata sandi
                inputLabel('Konfirmasi Kata Sandi Baru'),

                TextFormField(
                  controller: confirmPasswordController,
                  obscureText: hideConfirmPassword,
                  autocorrect: false,
                  enableSuggestions: false,
                  decoration: passwordDecoration(
                    'Ulangi kata sandi baru',
                    hideConfirmPassword,
                    () {
                      setState(() {
                        hideConfirmPassword = !hideConfirmPassword;
                      });
                    },
                  ),
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Konfirmasi kata sandi wajib diisi';
                    }

                    if (value != newPasswordController.text) {
                      return 'Konfirmasi kata sandi tidak sesuai';
                    }

                    return null;
                  },
                ),

                const SizedBox(height: 24),

                // Informasi keamanan
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(16),
                  decoration: BoxDecoration(
                    color: AppTheme.peach,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(
                        Icons.info_outline,
                        color: AppTheme.primary,
                        size: 24,
                      ),

                      const SizedBox(width: 12),

                      Expanded(
                        child: Text(
                          'Gunakan kata sandi minimal 8 karakter '
                          'dan hindari kata sandi yang mudah ditebak.',
                          style: GoogleFonts.poppins(
                            fontSize: 12,
                            color: AppTheme.brown,
                            height: 1.6,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 28),

                // Tombol simpan
                SizedBox(
                  width: double.infinity,
                  height: 54,
                  child: ElevatedButton(
                    onPressed: busy ? null : changePassword,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primary,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: Text(
                      'Simpan Kata Sandi',
                      style: GoogleFonts.poppins(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ),

                const SizedBox(height: 20),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
