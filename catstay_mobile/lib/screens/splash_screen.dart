import 'dart:async';
import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:get/get.dart';
import '../theme/app_theme.dart';
import 'login_screen.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen> {
  Timer? timer;

  @override
  void initState() {
    super.initState();

    // Berpindah ke halaman Login setelah 2 detik
    timer = Timer(const Duration(seconds: 2), () {
      if (mounted) {
        Get.off(() => const LoginScreen());
      }
    });
  }

  @override
  void dispose() {
    timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.background,
      body: SafeArea(
        child: Center(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Image.asset(
                'assets/images/logo_catstay.png',
                width: 80,
                height: 90,
              ),

              const SizedBox(height: 10),

              Text(
                'CatStay',
                style: GoogleFonts.poppins(
                  fontSize: 32,
                  fontWeight: FontWeight.bold,
                  color: AppTheme.brown,
                ),
              ),

              const SizedBox(height: 4),

              Text(
                'Penitipan Kucing Terpercaya',
                style: GoogleFonts.poppins(
                  fontSize: 12,
                  color: AppTheme.brown,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}