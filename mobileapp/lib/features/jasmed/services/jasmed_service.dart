import '../../../core/network/api_client.dart';
import '../models/jasmed_models.dart';

class JasmedService {
  final ApiClient api;
  const JasmedService(this.api);

  Future<JasmedListResponse> fetchJasmed({String status = ''}) async {
    final res = await api.get('/doctor/jasmed', query: {
      if (status.isNotEmpty) 'status': status,
    });
    return JasmedListResponse.fromJson(res);
  }
}
