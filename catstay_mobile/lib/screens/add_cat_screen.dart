
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import '../theme/app_theme.dart';
import '../controllers/cat_controller.dart';

class AddCatScreen extends StatefulWidget {
  const AddCatScreen({super.key});

  @override
  State<AddCatScreen> createState() => _AddCatScreenState();
}

class _AddCatScreenState extends State<AddCatScreen> {
  final formKey = GlobalKey<FormState>();

  final nameController = TextEditingController();
  final breedController = TextEditingController();
  final ageController = TextEditingController();
  final notesController = TextEditingController();

  final catController = Get.find<CatController>();

  String gender = 'Jantan';

  @override
  void dispose() {
    nameController.dispose();
    breedController.dispose();
    ageController.dispose();
    notesController.dispose();
    super.dispose();
  }

  // Dekorasi input
  InputDecoration inputDecoration(String hint) {
    return InputDecoration(
      hintText: hint,
      filled: true,
      fillColor: Colors.white,
      hintStyle: GoogleFonts.poppins(
        fontSize: 13,
        color: Colors.grey,
      ),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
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
          width: 2,
        ),
      ),
    );
  }

  // Label form
  Widget label(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 8),
      child: Text(
        text,
        style: GoogleFonts.poppins(
          fontSize: 14,
          fontWeight: FontWeight.w500,
          color: AppTheme.brown,
        ),
      ),
    );
  }

  // Menyimpan data kucing
  void saveCat() {
    if (formKey.currentState!.validate()) {
      catController.addCat({
        'name': nameController.text.trim(),
        'breed': breedController.text.trim(),
        'age': ageController.text.trim(),
        'gender': gender,
        'notes': notesController.text.trim(),
      });

      Get.back();

      Get.snackbar(
        'Berhasil',
        'Data kucing berhasil ditambahkan.',
        backgroundColor: AppTheme.peach,
        colorText: AppTheme.brown,
        snackPosition: SnackPosition.TOP,
      );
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
          'Tambah Kucing',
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
                // Foto sementara
                Center(
                  child: Container(
                    width: 110,
                    height: 110,
                    decoration: const BoxDecoration(
                      color: AppTheme.peach,
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.pets,
                      size: 50,
                      color: AppTheme.primary,
                    ),
                  ),
                ),

                const SizedBox(height: 24),

                label('Nama Kucing'),

                TextFormField(
                  controller: nameController,
                  decoration: inputDecoration(
                    'Masukkan nama kucing',
                  ),
                  validator: (value) {
                    if (value == null ||
                        value.trim().isEmpty) {
                      return 'Nama kucing wajib diisi';
                    }
                    return null;
                  },
                ),

                const SizedBox(height: 18),

                label('Ras Kucing'),

                TextFormField(
                  controller: breedController,
                  decoration: inputDecoration(
                    'Contoh: Persia',
                  ),
                  validator: (value) {
                    if (value == null ||
                        value.trim().isEmpty) {
                      return 'Ras kucing wajib diisi';
                    }
                    return null;
                  },
                ),

                const SizedBox(height: 18),

                label('Usia Kucing'),

                TextFormField(
                  controller: ageController,
                  decoration: inputDecoration(
                    'Contoh: 2 tahun',
                  ),
                  validator: (value) {
                    if (value == null ||
                        value.trim().isEmpty) {
                      return 'Usia kucing wajib diisi';
                    }
                    return null;
                  },
                ),

                const SizedBox(height: 18),

                label('Jenis Kelamin'),

                DropdownButtonFormField<String>(
                  initialValue: gender,
                  decoration: inputDecoration(
                    'Pilih jenis kelamin',
                  ),
                  items: const [
                    DropdownMenuItem(
                      value: 'Jantan',
                      child: Text('Jantan'),
                    ),
                    DropdownMenuItem(
                      value: 'Betina',
                      child: Text('Betina'),
                    ),
                  ],
                  onChanged: (value) {
                    if (value != null) {
                      setState(() {
                        gender = value;
                      });
                    }
                  },
                ),

                const SizedBox(height: 18),

                label('Catatan Kesehatan (Opsional)'),

                TextFormField(
                  controller: notesController,
                  maxLines: 3,
                  decoration: inputDecoration(
                    'Alergi, kondisi kesehatan, dan lainnya',
                  ),
                ),

                const SizedBox(height: 28),

                SizedBox(
                  width: double.infinity,
                  height: 54,
                  child: ElevatedButton(
                    onPressed: saveCat,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primary,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: Text(
                      'Simpan Data Kucing',
                      style: GoogleFonts.poppins(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
