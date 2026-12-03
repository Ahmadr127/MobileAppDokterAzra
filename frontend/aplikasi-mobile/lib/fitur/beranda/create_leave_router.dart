import 'package:flutter/material.dart';
import '../cuti/create_leave_screen.dart';

Future<bool> openCreateLeaveScreen(BuildContext context) async {
  final result = await Navigator.push<bool>(
    context,
    MaterialPageRoute(builder: (_) => const CreateLeaveScreen()),
  );
  return result == true;
}
