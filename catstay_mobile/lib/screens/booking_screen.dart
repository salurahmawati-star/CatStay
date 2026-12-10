
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';
import '../theme/app_theme.dart';
import '../controllers/cat_controller.dart';
import 'booking_summary_screen.dart';

class BookingScreen extends StatefulWidget {
  final Map<String, Object> room;

  const BookingScreen({
    super.key,
    required this.room,
  });

  @override
  State<BookingScreen> createState() => _BookingScreenState();
}

class _BookingScreenState extends State<BookingScreen> {
  final formKey = GlobalKey<FormState>();
  final notesController = TextEditingController();

  final catController = Get.isRegistered<CatController>()
      ? Get.find<CatController>()
      : Get.put(CatController(), permanent: true);

  int? selectedCat;

  DateTime? checkIn;
  DateTime? checkOut;

  bool grooming = false;
  bool extraFood = false;

  @override
  void dispose() {
    notesController.dispose();
    super.dispose();
  }

  // Dekorasi input
  InputDecoration inputDecoration(String hint) {
    return InputDecoration(
      hintText: hint,
      filled: true,
      fillColor: Colors.white,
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

  // Judul kolom
  Widget label(String text) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: Text(
        text,
        style: GoogleFonts.poppins(
          fontSize: 14,
          fontWeight: FontWeight.w600,
          color: AppTheme.brown,
        ),
      ),
    );
  }

  // Memilih tanggal penitipan
  Future<void> selectDate(bool isCheckIn) async {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);

    final firstDate = isCheckIn
        ? today
        : (checkIn ?? today).add(const Duration(days: 1));

    final selected = await showDatePicker(
      context: context,
      initialDate: firstDate,
      firstDate: firstDate,
      lastDate: firstDate.add(const Duration(days: 365)),
    );

    if (selected != null && mounted) {
      setState(() {
        if (isCheckIn) {
          checkIn = selected;
          checkOut = null;
        } else {
          checkOut = selected;
        }
      });
    }
  }

  // Tampilan pilihan tanggal
  Widget dateField(
      String hint,
      DateTime? date,
      VoidCallback onTap,
      ) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(12),
      child: InputDecorator(
        decoration: inputDecoration(hint).copyWith(
          suffixIcon: const Icon(
            Icons.calendar_today_outlined,
            color: AppTheme.primary,
          ),
        ),
        child: Text(
          date == null
              ? hint
              : DateFormat('dd/MM/yyyy').format(date),
          style: GoogleFonts.poppins(
            fontSize: 13,
            color: AppTheme.brown,
          ),
        ),
      ),
    );
  }

  // Durasi penitipan
  int get duration {
    if (checkIn == null || checkOut == null) {
      return 0;
    }

    return DateTime.utc(
      checkOut!.year,
      checkOut!.month,
      checkOut!.day,
    ).difference(
      DateTime.utc(
        checkIn!.year,
        checkIn!.month,
        checkIn!.day,
      ),
    ).inDays;
  }

  // Validasi pemesanan
  void continueBooking() {
    if (!formKey.currentState!.validate()) {
      return;
    }

    if (selectedCat == null ||
        selectedCat! >= catController.cats.length) {
      Get.snackbar(
        'Perhatian',
        'Silakan pilih kucing yang akan dititipkan.',
        backgroundColor: AppTheme.peach,
        colorText: AppTheme.brown,
      );
      return;
    }

    if (checkIn == null || checkOut == null) {
      Get.snackbar(
        'Perhatian',
        'Tanggal masuk dan keluar wajib diisi.',
        backgroundColor: AppTheme.peach,
        colorText: AppTheme.brown,
      );
      return;
    }

    if (duration <= 0) {
      Get.snackbar(
        'Perhatian',
        'Tanggal keluar harus setelah tanggal masuk.',
        backgroundColor: AppTheme.peach,
        colorText: AppTheme.brown,
      );
      return;
    }

    Get.to(
          () => BookingSummaryScreen(
        room: widget.room,
        cat: Map<String, String>.from(
          catController.cats[selectedCat!],
        ),
        checkIn: checkIn!,
        checkOut: checkOut!,
        duration: duration,
        grooming: grooming,
        extraFood: extraFood,
        notes: notesController.text.trim(),
      ),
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
          'Form Pemesanan',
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
                label('Kamar yang Dipilih'),

                // Informasi kamar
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
                  child: Row(
                    children: [
                      Container(
                        width: 65,
                        height: 65,
                        decoration: BoxDecoration(
                          color: AppTheme.peach,
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Icon(
                          widget.room['icon'] as IconData,
                          color: AppTheme.primary,
                          size: 35,
                        ),
                      ),

                      const SizedBox(width: 14),

                      Expanded(
                        child: Column(
                          crossAxisAlignment:
                          CrossAxisAlignment.start,
                          children: [
                            Text(
                              widget.room['name'] as String,
                              style: GoogleFonts.poppins(
                                fontSize: 17,
                                fontWeight: FontWeight.w600,
                                color: AppTheme.brown,
                              ),
                            ),
                            const SizedBox(height: 5),
                            Text(
                              '${widget.room['price']} /hari',
                              style: GoogleFonts.poppins(
                                fontSize: 14,
                                color: AppTheme.primary,
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),

                const SizedBox(height: 24),

                // Pilihan kucing
                label('Pilih Kucing'),

                Obx(
                      () => DropdownButtonFormField<int>(
                    initialValue: selectedCat,
                    isExpanded: true,
                    decoration: inputDecoration(
                      'Pilih kucing yang akan dititipkan',
                    ),
                    items: List.generate(
                      catController.cats.length,
                          (index) => DropdownMenuItem<int>(
                        value: index,
                        child: Text(
                          catController.cats[index]['name']!,
                        ),
                      ),
                    ),
                    onChanged: (value) {
                      setState(() {
                        selectedCat = value;
                      });
                    },
                    validator: (value) {
                      if (value == null) {
                        return 'Silakan pilih kucing';
                      }
                      return null;
                    },
                  ),
                ),

                const SizedBox(height: 22),

                label('Tanggal Masuk'),

                dateField(
                  'Pilih tanggal masuk',
                  checkIn,
                      () => selectDate(true),
                ),

                const SizedBox(height: 20),

                label('Tanggal Keluar'),

                dateField(
                  'Pilih tanggal keluar',
                  checkOut,
                      () => selectDate(false),
                ),

                const SizedBox(height: 16),

                // Durasi
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(14),
                  decoration: BoxDecoration(
                    color: AppTheme.peach,
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    'Durasi penitipan: $duration hari',
                    style: GoogleFonts.poppins(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: AppTheme.brown,
                    ),
                  ),
                ),

                const SizedBox(height: 24),

                label('Perawatan Tambahan (Opsional)'),

                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  activeColor: AppTheme.primary,
                  title: Text(
                    'Grooming',
                    style: GoogleFonts.poppins(
                      fontSize: 14,
                      color: AppTheme.brown,
                    ),
                  ),
                  subtitle: const Text('Rp35.000'),
                  value: grooming,
                  onChanged: (value) {
                    setState(() {
                      grooming = value ?? false;
                    });
                  },
                ),

                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  activeColor: AppTheme.primary,
                  title: Text(
                    'Makanan Tambahan',
                    style: GoogleFonts.poppins(
                      fontSize: 14,
                      color: AppTheme.brown,
                    ),
                  ),
                  subtitle: const Text('Rp15.000'),
                  value: extraFood,
                  onChanged: (value) {
                    setState(() {
                      extraFood = value ?? false;
                    });
                  },
                ),

                const SizedBox(height: 20),

                label('Catatan Khusus (Opsional)'),

                TextFormField(
                  controller: notesController,
                  maxLines: 3,
                  decoration: inputDecoration(
                    'Masukkan kebutuhan khusus kucing',
                  ),
                ),

                const SizedBox(height: 28),

                SizedBox(
                  width: double.infinity,
                  height: 54,
                  child: ElevatedButton(
                    onPressed: continueBooking,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primary,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: Text(
                      'Lanjut ke Estimasi Biaya',
                      style: GoogleFonts.poppins(
                        fontSize: 14,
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
