
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import '../theme/app_theme.dart';
import '../controllers/profile_controller.dart';
import '../controllers/cat_controller.dart';
import '../controllers/booking_controller.dart';
import '../controllers/notification_controller.dart';
import 'login_screen.dart';
import 'edit_profile_screen.dart';
import 'change_password_screen.dart';

class ProfileScreen extends StatelessWidget {
  const ProfileScreen({super.key});

  // Pesan sementara
  void showMessage(BuildContext context, String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message)),
    );
  }

  // Informasi profil
  Widget profileInfo(
      IconData icon,
      String label,
      String value,
      ) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 12),
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: AppTheme.peach,
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              icon,
              color: AppTheme.primary,
              size: 23,
            ),
          ),

          const SizedBox(width: 14),

          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  label,
                  style: GoogleFonts.poppins(
                    fontSize: 12,
                    color: AppTheme.brown,
                  ),
                ),

                const SizedBox(height: 4),

                Text(
                  value.isEmpty ? 'Belum diisi' : value,
                  style: GoogleFonts.poppins(
                    fontSize: 14,
                    fontWeight: FontWeight.w500,
                    color: AppTheme.brown,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  // Menu pengaturan
  Widget menuItem(
      IconData icon,
      String title,
      VoidCallback onTap,
      ) {
    return ListTile(
      contentPadding: const EdgeInsets.symmetric(
        horizontal: 14,
        vertical: 5,
      ),
      leading: Icon(
        icon,
        color: AppTheme.primary,
      ),
      title: Text(
        title,
        style: GoogleFonts.poppins(
          fontSize: 14,
          fontWeight: FontWeight.w500,
          color: AppTheme.brown,
        ),
      ),
      trailing: const Icon(
        Icons.chevron_right,
        color: AppTheme.brown,
      ),
      onTap: onTap,
    );
  }

  // Konfirmasi keluar akun
  void logout() {
    Get.defaultDialog(
      title: 'Keluar Akun',
      titleStyle: GoogleFonts.poppins(
        fontSize: 18,
        fontWeight: FontWeight.w600,
        color: AppTheme.brown,
      ),
      backgroundColor: AppTheme.background,
      content: Padding(
        padding: const EdgeInsets.all(12),
        child: Text(
          'Apakah kamu yakin ingin keluar dari akun CatStay?',
          textAlign: TextAlign.center,
          style: GoogleFonts.poppins(
            fontSize: 13,
            color: AppTheme.brown,
          ),
        ),
      ),
      textConfirm: 'Keluar',
      textCancel: 'Batal',
      buttonColor: AppTheme.primary,
      confirmTextColor: Colors.white,
      cancelTextColor: AppTheme.primary,
      onConfirm: () {
        // Menghapus data sesi sementara
        Get.delete<ProfileController>(force: true);
        Get.delete<CatController>(force: true);
        Get.delete<BookingController>(force: true);
        Get.delete<NotificationController>(force: true);

        Get.back();
        Get.offAll(() => const LoginScreen());
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    final profileController =
    Get.isRegistered<ProfileController>()
        ? Get.find<ProfileController>()
        : Get.put(
      ProfileController(),
      permanent: true,
    );

    return Scaffold(
      backgroundColor: AppTheme.background,

      appBar: AppBar(
        centerTitle: true,
        surfaceTintColor: Colors.transparent,
        title: Text(
          'Profil Pengguna',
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
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              // Foto dan nama pengguna
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(24),
                decoration: BoxDecoration(
                  color: AppTheme.peach,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Column(
                  children: [
                    Container(
                      width: 100,
                      height: 100,
                      decoration: BoxDecoration(
                        color: Colors.white,
                        shape: BoxShape.circle,
                        border: Border.all(
                          color: AppTheme.primary,
                          width: 2,
                        ),
                      ),
                      child: const Icon(
                        Icons.person_outline,
                        size: 55,
                        color: AppTheme.primary,
                      ),
                    ),

                    const SizedBox(height: 16),

                    Obx(
                          () => Text(
                        profileController.name.value,
                        textAlign: TextAlign.center,
                        style: GoogleFonts.poppins(
                          fontSize: 21,
                          fontWeight: FontWeight.bold,
                          color: AppTheme.brown,
                        ),
                      ),
                    ),

                    const SizedBox(height: 6),

                    Obx(
                          () => Text(
                        profileController.email.value,
                        style: GoogleFonts.poppins(
                          fontSize: 13,
                          color: AppTheme.brown,
                        ),
                      ),
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 26),

              Text(
                'Informasi Pribadi',
                style: GoogleFonts.poppins(
                  fontSize: 18,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 14),

              // Data pengguna
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: AppTheme.border,
                  ),
                ),
                child: Obx(
                      () => Column(
                    children: [
                      profileInfo(
                        Icons.person_outline,
                        'Nama Lengkap',
                        profileController.name.value,
                      ),

                      const Divider(color: AppTheme.border),

                      profileInfo(
                        Icons.email_outlined,
                        'Email',
                        profileController.email.value,
                      ),

                      const Divider(color: AppTheme.border),

                      profileInfo(
                        Icons.phone_outlined,
                        'Nomor Telepon',
                        profileController.phone.value,
                      ),

                      const Divider(color: AppTheme.border),

                      profileInfo(
                        Icons.location_on_outlined,
                        'Alamat',
                        profileController.address.value,
                      ),
                    ],
                  ),
                ),
              ),

              const SizedBox(height: 26),

              Text(
                'Pengaturan Akun',
                style: GoogleFonts.poppins(
                  fontSize: 18,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 14),

              // Menu pengaturan akun
              Container(
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(
                    color: AppTheme.border,
                  ),
                ),
                child: Column(
                  children: [
                    menuItem(
                      Icons.edit_outlined,
                      'Ubah Profil',
                          () {
                        Get.to(() => const EditProfileScreen());
                      },
                    ),

                    const Divider(
                      color: AppTheme.border,
                      height: 1,
                    ),

                    menuItem(
                      Icons.lock_outline,
                      'Ubah Kata Sandi',
                          () {
                        Get.to(() => const ChangePasswordScreen());
                      },
                    ),
                  ],
                ),
              ),

              const SizedBox(height: 26),

              // Tombol keluar
              SizedBox(
                width: double.infinity,
                height: 52,
                child: OutlinedButton.icon(
                  onPressed: logout,
                  icon: const Icon(Icons.logout),
                  label: Text(
                    'Keluar Akun',
                    style: GoogleFonts.poppins(
                      fontSize: 14,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                  style: OutlinedButton.styleFrom(
                    foregroundColor: Colors.redAccent,
                    side: const BorderSide(
                      color: Colors.redAccent,
                    ),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                ),
              ),

              const SizedBox(height: 20),

              Center(
                child: Text(
                  'CatStay Mobile • Versi 1.0.0',
                  style: GoogleFonts.poppins(
                    fontSize: 11,
                    color: AppTheme.brown,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
