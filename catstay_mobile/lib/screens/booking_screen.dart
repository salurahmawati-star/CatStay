import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import 'package:intl/intl.dart';

import '../theme/app_theme.dart';
import '../controllers/cat_controller.dart';
import 'add_cat_screen.dart';
import 'booking_summary_screen.dart';
import '../services/api_service.dart';

class BookingScreen extends StatefulWidget {
  final Map<String, Object> room;

  const BookingScreen({super.key, required this.room});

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

  List<Map<String, dynamic>> services = [];
  final selectedServices = <int>{};
  bool busy = false;
  bool servicesLoading = true;
  String servicesError = '';
  @override
  void initState() {
    super.initState();
    loadServices();
  }

  Future<void> loadServices() async {
    setState(() {
      servicesLoading = true;
      servicesError = '';
    });
    try {
      final response = await ApiService.get(
        '/additional-services',
        authenticated: false,
      );
      if (!mounted) return;
      setState(() {
        services = (response['data'] as List)
            .map((e) => Map<String, dynamic>.from(e as Map))
            .toList();
        selectedServices.clear();
      });
    } catch (e) {
      if (mounted) setState(() => servicesError = e.toString());
    } finally {
      if (mounted) setState(() => servicesLoading = false);
    }
  }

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
      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: AppTheme.border),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(12),
        borderSide: const BorderSide(color: AppTheme.primary, width: 2),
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
  Widget dateField(String hint, DateTime? date, VoidCallback onTap) {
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
          date == null ? hint : DateFormat('dd/MM/yyyy').format(date),
          style: GoogleFonts.poppins(fontSize: 13, color: AppTheme.brown),
        ),
      ),
    );
  }

  // Durasi penitipan
  int get duration {
    if (checkIn == null || checkOut == null) {
      return 0;
    }

    return DateTime.utc(checkOut!.year, checkOut!.month, checkOut!.day)
        .difference(DateTime.utc(checkIn!.year, checkIn!.month, checkIn!.day))
        .inDays;
  }

  // Validasi pemesanan
  Future<void> continueBooking() async {
    if (busy || servicesLoading || servicesError.isNotEmpty) return;
    if (!formKey.currentState!.validate()) {
      return;
    }

    if (selectedCat == null ||
        !catController.cats.any(
          (c) => int.tryParse(c['id'] ?? '') == selectedCat,
        )) {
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

    if (duration <= 0 || duration > 365) {
      Get.snackbar(
        'Perhatian',
        'Tanggal keluar harus setelah tanggal masuk.',
        backgroundColor: AppTheme.peach,
        colorText: AppTheme.brown,
      );
      return;
    }

    final request = <String, dynamic>{
      'cat_id': selectedCat,
      'room_id': widget.room['id'],
      'check_in': DateFormat('yyyy-MM-dd').format(checkIn!),
      'check_out': DateFormat('yyyy-MM-dd').format(checkOut!),
      'additional_services': selectedServices.toList(),
      'notes': notesController.text.trim(),
    };
    final cat = Map<String, String>.from(
      catController.cats.firstWhere(
        (c) => int.tryParse(c['id'] ?? '') == selectedCat,
      ),
    );
    setState(() => busy = true);
    try {
      final result = await ApiService.post('/bookings/estimate', request);
      if (!mounted) return;
      await Get.to(
        () => BookingSummaryScreen(
          room: widget.room,
          cat: cat,
          checkIn: checkIn!,
          checkOut: checkOut!,
          request: request,
          estimate: Map<String, dynamic>.from(result['data'] as Map),
        ),
      );
    } catch (e) {
      if (mounted) Get.snackbar('Estimasi gagal', e.toString());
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
                    border: Border.all(color: AppTheme.border),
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
                          crossAxisAlignment: CrossAxisAlignment.start,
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
                    initialValue:
                        catController.cats.any(
                          (c) => int.tryParse(c['id'] ?? '') == selectedCat,
                        )
                        ? selectedCat
                        : null,
                    isExpanded: true,
                    decoration: inputDecoration(
                      'Pilih kucing yang akan dititipkan',
                    ),
                    items: List.generate(
                      catController.cats.length,
                      (index) => DropdownMenuItem<int>(
                        value: int.parse(catController.cats[index]['id']!),
                        child: Text(catController.cats[index]['name']!),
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

                Obx(
                  () => catController.loading.value
                      ? const LinearProgressIndicator()
                      : catController.error.value.isNotEmpty
                      ? TextButton(
                          onPressed: catController.loadCats,
                          child: const Text('Gagal memuat kucing. Coba lagi'),
                        )
                      : catController.cats.isEmpty
                      ? TextButton(
                          onPressed: () => Get.to(() => const AddCatScreen()),
                          child: const Text('Tambah kucing dahulu'),
                        )
                      : const SizedBox.shrink(),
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

                if (servicesLoading) const LinearProgressIndicator(),
                if (servicesError.isNotEmpty)
                  TextButton(
                    onPressed: loadServices,
                    child: Text(servicesError),
                  ),
                ...services.map(
                  (service) => CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    activeColor: AppTheme.primary,
                    title: Text(service['name'].toString()),
                    subtitle: Text(
                      NumberFormat.currency(
                        locale: 'id_ID',
                        symbol: 'Rp',
                        decimalDigits: 0,
                      ).format(service['price']),
                    ),
                    value: selectedServices.contains(service['id']),
                    onChanged: busy
                        ? null
                        : (value) {
                            setState(() {
                              if (value == true) {
                                selectedServices.add(service['id'] as int);
                              } else {
                                selectedServices.remove(service['id']);
                              }
                            });
                          },
                  ),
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
                    onPressed:
                        busy || servicesLoading || servicesError.isNotEmpty
                        ? null
                        : continueBooking,
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppTheme.primary,
                      foregroundColor: Colors.white,
                      elevation: 0,
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: Text(
                      busy ? 'Memproses...' : 'Lanjut ke Estimasi Biaya',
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
