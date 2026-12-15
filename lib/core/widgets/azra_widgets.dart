import 'package:flutter/material.dart';
import '../theme/azra_theme.dart';

class AzraCard extends StatelessWidget {
  final Widget child;
  final EdgeInsetsGeometry? padding;
  final Color? accentColor;

  const AzraCard({
    super.key,
    required this.child,
    this.padding,
    this.accentColor,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AzraColors.border),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0F172A).withValues(alpha: 0.06),
            blurRadius: 12,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(16),
        child: Container(
          decoration: accentColor != null
              ? BoxDecoration(
                  border: Border(left: BorderSide(color: accentColor!, width: 4)),
                )
              : null,
          padding: padding ?? const EdgeInsets.all(14),
          child: child,
        ),
      ),
    );
  }
}

class AzraLoadingButton extends StatelessWidget {
  final String label;
  final bool loading;
  final VoidCallback? onPressed;
  final Color? backgroundColor;
  final Color? foregroundColor;
  final IconData? icon;

  const AzraLoadingButton({
    super.key,
    required this.label,
    required this.loading,
    required this.onPressed,
    this.backgroundColor,
    this.foregroundColor,
    this.icon,
  });

  @override
  Widget build(BuildContext context) {
    final bg = backgroundColor ?? AzraColors.pine;
    final fg = foregroundColor ?? Colors.white;
    final disabled = loading || onPressed == null;

    return Container(
      decoration: BoxDecoration(
        borderRadius: BorderRadius.circular(12),
        boxShadow: disabled
            ? null
            : [
                BoxShadow(
                  color: bg.withValues(alpha: 0.28),
                  blurRadius: 10,
                  offset: const Offset(0, 4),
                ),
              ],
      ),
      child: ElevatedButton(
        onPressed: disabled ? null : onPressed,
        style: ElevatedButton.styleFrom(
          backgroundColor: bg,
          foregroundColor: fg,
          disabledBackgroundColor: const Color(0xFFCBD5E1),
          disabledForegroundColor: Colors.grey.shade600,
          elevation: 0,
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
        child: loading
            ? Row(
                mainAxisAlignment: MainAxisAlignment.center,
                mainAxisSize: MainAxisSize.min,
                children: [
                  SizedBox(
                    width: 16,
                    height: 16,
                    child: CircularProgressIndicator(
                      strokeWidth: 2.2,
                      valueColor: AlwaysStoppedAnimation<Color>(fg),
                    ),
                  ),
                  const SizedBox(width: 8),
                  const Text('Memproses...', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                ],
              )
            : Row(
                mainAxisAlignment: MainAxisAlignment.center,
                mainAxisSize: MainAxisSize.min,
                children: [
                  if (icon != null) ...[
                    Icon(icon, size: 17),
                    const SizedBox(width: 6),
                  ],
                  Text(label, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                ],
              ),
      ),
    );
  }
}

class AzraBadge extends StatelessWidget {
  final String text;
  final Color background;
  final Color foreground;

  const AzraBadge({
    super.key,
    required this.text,
    required this.background,
    required this.foreground,
  });

  factory AzraBadge.forStatus(String status) {
    switch (status) {
      case 'disetujui':
      case 'sudah_visit':
      case 'cair':
      case 'approved':
        return const AzraBadge(
          text: 'Disetujui',
          background: Color(0xFFDCFCE7),
          foreground: Color(0xFF166534),
        );
      case 'ditolak':
      case 'rejected':
        return const AzraBadge(
          text: 'Ditolak',
          background: Color(0xFFFFE4E6),
          foreground: Color(0xFF9F1239),
        );
      case 'dibatalkan':
        return const AzraBadge(
          text: 'Dibatalkan',
          background: Color(0xFFE2E8F0),
          foreground: Color(0xFF334155),
        );
      case 'terverifikasi':
        return const AzraBadge(
          text: 'Verifikasi',
          background: Color(0xFFDBEAFE),
          foreground: Color(0xFF1E40AF),
        );
      default:
        return const AzraBadge(
          text: 'Proses',
          background: Color(0xFFFEF3C7),
          foreground: Color(0xFF92400E),
        );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        text,
        style: TextStyle(
          color: foreground,
          fontSize: 11,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}

void showAzraSnack(BuildContext context, String message, {bool isError = false}) {
  ScaffoldMessenger.of(context).showSnackBar(
    SnackBar(
      behavior: SnackBarBehavior.floating,
      backgroundColor: isError ? const Color(0xFFBE123C) : AzraColors.dark,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      content: Row(
        children: [
          Icon(
            isError ? Icons.error_outline : Icons.check_circle_outline,
            color: Colors.white,
            size: 18,
          ),
          const SizedBox(width: 8),
          Expanded(
            child: Text(message, style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600)),
          ),
        ],
      ),
    ),
  );
}
