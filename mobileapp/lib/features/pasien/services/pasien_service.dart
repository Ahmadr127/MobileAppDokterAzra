import '../../../core/network/api_client.dart';
import '../models/pasien_models.dart';

class PasienService {
  final ApiClient api;
  const PasienService(this.api);

  Future<PasienVisitsResponse> fetchVisits({String status = '', String search = ''}) async {
    final res = await api.get('/doctor/visits', query: {
      if (status.isNotEmpty) 'status': status,
      if (search.isNotEmpty) 'search': search,
    });
    return PasienVisitsResponse.fromJson(res);
  }

  Future<void> updateVisitStatus(int id, String nextStatus) async {
    await api.patch('/doctor/visits/$id/status', body: {'visit_status': nextStatus});
  }
}
