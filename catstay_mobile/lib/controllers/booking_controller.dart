import 'package:flutter/material.dart';
import 'package:get/get.dart';

import '../services/api_service.dart';

class BookingController extends GetxController {
  final bookings = <Map<String, dynamic>>[].obs;
  final loading = false.obs;
  final error = ''.obs;
  static Map<String, dynamic> normalize(Map raw) {
    final room = raw['room'] as Map? ?? {};
    final cat = raw['cat'] as Map? ?? {};
    final payment = raw['payment'] as Map? ?? {};
    final services = raw['additional_services'] as List? ?? [];
    final name = room['name']?.toString() ?? '-';
    return {
      ...Map<String, dynamic>.from(raw),
      'bookingId': raw['id'],
      'id': raw['booking_code'].toString(),
      'roomName': name,
      'roomIcon': name.contains('VIP')
          ? Icons.star_outline
          : name.contains('Deluxe')
          ? Icons.weekend_outlined
          : Icons.home_outlined,
      'catName': cat['name'] ?? '-',
      'catBreed': cat['breed'] ?? '-',
      'checkIn': DateTime.parse(raw['check_in'].toString().substring(0, 10)),
      'checkOut': DateTime.parse(raw['check_out'].toString().substring(0, 10)),
      'total': raw['total_price'],
      'rawStatus': raw['status'],
      'status':
          {
            'pending': 'Menunggu Konfirmasi',
            'confirmed': 'Dikonfirmasi',
            'checked_in': 'Sedang Dititipkan',
            'completed': 'Selesai',
            'cancelled': 'Dibatalkan',
          }[raw['status']] ??
          raw['status'].toString(),
      'paymentMethod':
          {
            'bank_transfer': 'Transfer Bank',
            'e_wallet': 'E-Wallet',
            'cash': 'Bayar di Tempat',
          }[payment['payment_method']] ??
          '-',
      'paymentStatus':
          {
            'pending': 'Menunggu Verifikasi',
            'verified': 'Terverifikasi',
            'rejected': 'Ditolak',
          }[payment['status']] ??
          'Belum Dibayar',
      'services': services,
      'reports': raw['daily_reports'] ?? [],
    };
  }

  Future<void> loadBookings() async {
    if (loading.value) return;
    loading.value = true;
    error.value = '';
    bookings.clear();
    try {
      final response = await ApiService.get('/bookings');
      bookings.assignAll(
        (response['data'] as List).map((e) => normalize(e as Map)),
      );
    } catch (e) {
      error.value = e.toString();
    } finally {
      loading.value = false;
    }
  }

  Future<Map<String, dynamic>> detail(dynamic id) async =>
      normalize((await ApiService.get('/bookings/$id'))['data'] as Map);
}
