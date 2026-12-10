
import 'package:get/get.dart';

class ProfileController extends GetxController {
  final name = 'Pengguna CatStay'.obs;
  final email = 'demo@catstay.com'.obs;
  final phone = ''.obs;
  final address = ''.obs;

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
