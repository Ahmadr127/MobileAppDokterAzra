import '../../../core/network/api_client.dart';
import '../models/beranda_models.dart';

class BerandaService {
  final ApiClient api;
  const BerandaService(this.api);

  Future<BerandaSummary> fetchHome() async {
    final res = await api.get('/doctor/home');
    return BerandaSummary.fromJson(res);
  }

  Future<void> approveKsmLeave(int id) async {
    await api.post('/doctor/leaves/$id/ksm-approve');
  }

  Future<void> rejectKsmLeave(int id, String note) async {
    await api.post('/doctor/leaves/$id/ksm-reject', body: {'reviewer_note': note});
  }
}
