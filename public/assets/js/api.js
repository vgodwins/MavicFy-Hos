const api = (() => {
  const baseUrl = '';

  async function request(method, path, body = null, role = null) {
    const headers = { 'Accept': 'application/json' };
    if (body) headers['Content-Type'] = 'application/json';
    if (role) headers['X-Role'] = role;

    const res = await fetch(baseUrl + path, {
      method,
      headers,
      body: body ? JSON.stringify(body) : null
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const msg = (data && data.error) ? data.error : `HTTP ${res.status}`;
      throw new Error(msg);
    }
    return data;
  }

  // Hospitals
  const getHospitals = () => request('GET', '/hospitals');
  const createHospital = (payload, role) => request('POST', '/hospitals', payload, role);
  const updateHospital = (id, payload, role) => request('PUT', `/hospitals/${id}`, payload, role);

  // Patients
  const getPatients = (hospitalId) => request('GET', `/hospitals/${hospitalId}/patients`);
  const createPatient = (hospitalId, payload, role) => request('POST', `/hospitals/${hospitalId}/patients`, payload, role);
  const updatePatient = (hospitalId, patientId, payload, role) => request('PUT', `/hospitals/${hospitalId}/patients/${patientId}`, payload, role);

  // Generic hospital-scoped resources
  const resourceList = (hospitalId, resourcePath, global = false) => {
    const path = global ? `/${resourcePath}` : `/hospitals/${hospitalId}/${resourcePath}`;
    return request('GET', path);
  };
  const resourceCreate = (hospitalId, resourcePath, payload, role, global = false) => {
    const path = global ? `/${resourcePath}` : `/hospitals/${hospitalId}/${resourcePath}`;
    return request('POST', path, payload, role);
  };
  const resourceUpdate = (hospitalId, resourcePath, id, payload, role, global = false) => {
    const path = global ? `/${resourcePath}/${id}` : `/hospitals/${hospitalId}/${resourcePath}/${id}`;
    return request('PUT', path, payload, role);
  };

  // POS
  const posCheckout = (hospitalId, payload, role) => request('POST', `/hospitals/${hospitalId}/pos-sales/checkout`, payload, role);
  const posSales = (hospitalId) => request('GET', `/hospitals/${hospitalId}/pos-sales`);

  return {
    getHospitals,
    createHospital,
    updateHospital,
    getPatients,
    createPatient,
    updatePatient,
    resourceList,
    resourceCreate,
    resourceUpdate
    , posCheckout, posSales
  };
})();
