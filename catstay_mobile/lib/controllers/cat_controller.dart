
import 'package:get/get.dart';

class CatController extends GetxController {
  final cats = <Map<String, String>>[
    {
      'name': 'Milo',
      'breed': 'Persia',
      'age': '2 tahun',
      'gender': 'Jantan',
    },
    {
      'name': 'Luna',
      'breed': 'Anggora',
      'age': '1 tahun',
      'gender': 'Betina',
    },
  ].obs;

  void addCat(Map<String, String> cat) {
    cats.add(cat);
  }
}
