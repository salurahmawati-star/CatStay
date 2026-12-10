import 'package:flutter_test/flutter_test.dart';
import 'package:catstay_mobile/main.dart';
import 'package:catstay_mobile/screens/splash_screen.dart';
import 'package:catstay_mobile/screens/login_screen.dart';

void main() {
  testWidgets('CatStay Mobile menampilkan Splash Screen',
          (WidgetTester tester) async {
        await tester.pumpWidget(const CatStayApp());

        expect(find.byType(SplashScreen), findsOneWidget);

        await tester.pump(const Duration(seconds: 3));
        await tester.pumpAndSettle();

        expect(find.byType(LoginScreen), findsOneWidget);
      });
}