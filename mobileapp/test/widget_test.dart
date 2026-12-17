import 'package:flutter_test/flutter_test.dart';
import 'package:dokter_azra/main.dart';

void main() {
  testWidgets('DokterAzra renders login screen', (WidgetTester tester) async {
    await tester.pumpWidget(const DokterAzraApp(skipAutoRestore: true));
    await tester.pumpAndSettle();

    expect(find.text('Masuk Portal DokterAzra'), findsOneWidget);
    expect(find.text('Masuk'), findsOneWidget);
  });
}
