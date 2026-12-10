
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import '../theme/app_theme.dart';
import '../controllers/profile_controller.dart';

class EditProfileScreen extends StatefulWidget {
  const EditProfileScreen({super.key});

  @override
  State<EditProfileScreen> createState() =>
      _EditProfileScreenState();
}

class _EditProfileScreenState
    extends State<EditProfileScreen> {
  final formKey = GlobalKey<FormState>();

  final profileController = Get.find<ProfileController>();

  late TextEditingController nameController;
  late TextEditingController emailController;
  late TextEditingController phoneController;
  late TextEditingController addressController;

  @override
  void initState() {
    super.initState();

    // Mengambil data profil sebelumnya
    nameController = TextEditingController(
      text: profileController.name.value,
    );

    emailController = TextEditingController(
      text: profileController.email.value,
    );

    phoneController = TextEditingController(
      text: profileController.phone.value,
    );

    addressController = TextEditingController(
      text: profileController.address.value,
    );
  }

  @override
  void dispose() {
    nameController.dispose();
    emailController.dispose();
    phoneController.dispose();
    addressController.dispose();

    super.dispose();
  }

  // Desain input
  InputDecoration inputDecoration(
      String hint,
      IconData icon,
      ) {
    return InputDecoration(
      hintText: hint,
      hintStyle: GoogleFonts.poppins(
        fontSize: 13,
        color: AppTheme.brown.withValues(alpha: 0.5),
      ),
      prefixIcon: Icon(
        icon,
        color: AppTheme.primary,
      ),
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.all(16),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(
          color: AppTheme.border,
        ),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(
          color: AppTheme.border,
        ),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(
          color: AppTheme.primary,
          width: 1.5,
        ),
      ),
    );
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

  // Menyimpan perubahan profil
  void saveProfile() {
    if (!formKey.currentState!.validate()) {
      return;
    }

    profileController.updateProfile(
      newName: nameController.text.trim(),
      newEmail: emailController.text.trim(),
      newPhone: phoneController.text.trim(),
      newAddress: addressController.text.trim(),
    );

    Get.back();

    Get.snackbar(
      'Berhasil',
      'Data profil berhasil diperbarui.',
      backgroundColor: AppTheme.peach,
      colorText: AppTheme.brown,
      snackPosition: SnackPosition.TOP,
      margin: const EdgeInsets.all(16),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.background,

      appBar: AppBar(
        centerTitle: true,
        surfaceTintColor: Colors.transparent,
        title: Text(
          'Ubah Profil',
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
                // Foto profil
                Center(
                  child: Container(
                    width: 110,
                    height: 110,
                    decoration: BoxDecoration(
                      color: AppTheme.peach,
                      shape: BoxShape.circle,
                      border: Border.all(
                        color: AppTheme.primary,
                        width: 2,
                      ),
                    ),
                    child: const Icon(
                      Icons.person_outline,
                      size: 60,
                      color: AppTheme.primary,
                    ),
                  ),
                ),

                const SizedBox(height: 24),

                Text(
                  'Informasi Pribadi',
                  style: GoogleFonts.poppins(
                    fontSize: 22,
                    fontWeight: FontWeight.bold,
                    color: AppTheme.brown,
                  ),
                ),

                const SizedBox(height: 8),

                Text(
                  'Perbarui informasi akun CatStay kamu.',
                  style: GoogleFonts.poppins(
                    fontSize: 13,
                    color: AppTheme.brown,
                  ),
                ),

                const SizedBox(height: 26),

                // Nama lengkap
                inputLabel('Nama Lengkap'),

                TextFormField(
                  controller: nameController,
                  textCapitalization:
                  TextCapitalization.words,
                  decoration: inputDecoration(
                    'Masukkan nama lengkap',
                    Icons.person_outline,
                  ),
                  validator: (value) {
                    if (value == null ||
                        value.trim().isEmpty) {
                      return 'Nama lengkap wajib diisi';
                    }

                    return null;
                  },
                ),

                const SizedBox(height: 20),

                // Email
                inputLabel('Email'),

                TextFormField(
                  controller: emailController,
                  keyboardType:
                  TextInputType.emailAddress,
                  decoration: inputDecoration(
                    'Masukkan email',
                    Icons.email_outlined,
                  ),
                  validator: (value) {
                    if (value == null ||
                        value.trim().isEmpty) {
                      return 'Email wajib diisi';
                    }

                    if (!GetUtils.isEmail(value.trim())) {
                      return 'Format email tidak valid';
                    }

                    return null;
                  },
                ),

                const SizedBox(height: 20),

                // Nomor telepon
                inputLabel('Nomor Telepon'),

                TextFormField(
                  controller: phoneController,
                  keyboardType: TextInputType.phone,
                  decoration: inputDecoration(
                    'Masukkan nomor telepon',
                    Icons.phone_outlined,
                  ),
                  validator: (value) {
                    if (value == null ||
                        value.trim().isEmpty) {
                      return 'Nomor telepon wajib diisi';
                    }

                    if (!RegExp(r'^\+?[0-9]{10,15}$')
                        .hasMatch(value.trim())) {
                      return 'Nomor telepon tidak valid';
                    }

                    return null;
                  },
                ),

                const SizedBox(height: 20),

                // Alamat
                inputLabel('Alamat'),

                TextFormField(
                  controller: addressController,
                  maxLines: 3,
                  keyboardType: TextInputType.multiline,
                  decoration: inputDecoration(
                    'Masukkan alamat lengkap',
                    Icons.location_on_outlined,
                  ),
                  validator: (value) {
                    if (value == null ||
                        value.trim().isEmpty) {
                      return 'Alamat wajib diisi';
                    }

                    return null;
                  },
                ),

                const SizedBox(height: 30),

                // Tombol simpan
                SizedBox(
                  width: double.infinity,
                  height: 54,
                  child: ElevatedButton(
                    onPressed: saveProfile,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primary,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius:
                        BorderRadius.circular(12),
                      ),
                    ),
                    child: Text(
                      'Simpan Perubahan',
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

