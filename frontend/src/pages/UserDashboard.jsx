import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import LiveMap from '../components/LiveMap';
import { API_ENDPOINTS, SOCKET_CONFIG } from '../config/api';
import { io } from 'socket.io-client';
import './Dashboard.css';

export default function UserDashboard() {
  const { user, loading: authLoading, logout, getHeaders, isAdmin } = useAuth();
  const navigate = useNavigate();
  const [accidents, setAccidents] = useState([]);
  const [formData, setFormData] = useState({
    lat: '23.7808',
    lng: '90.4071',
    severity: 'medium',
    occ_time: new Date().toISOString().slice(0, 19),
  });
  const [medicalRecords, setMedicalRecords] = useState([]);
  const [paymentMethod, setPaymentMethod] = useState({});
  const [transactionIds, setTransactionIds] = useState({});
  const [notifyMsg, setNotifyMsg] = useState('');
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    if (!authLoading && !user) navigate('/login', { replace: true });
  }, [user, authLoading, navigate]);

  const fetchAccidents = async () => {
    try {
      const res = await fetch(API_ENDPOINTS.ACCIDENTS, { headers: getHeaders() });
      const data = await res.json();
      setAccidents(Array.isArray(data) ? data : []);
    } catch (e) {
      setAccidents([]);
    }
  };

  const fetchMedicalRecords = async () => {
    try {
      const res = await fetch(API_ENDPOINTS.MEDICAL_ACTION('patient_records'), { headers: getHeaders() });
      const data = await res.json();
      setMedicalRecords(Array.isArray(data) ? data : []);
    } catch (e) {
      setMedicalRecords([]);
    }
  };

  useEffect(() => {
    if (user) {
      fetchAccidents();
      fetchMedicalRecords();
    }
  }, [user]);

  useEffect(() => {
    if (!user) return;
    const socket = io(SOCKET_CONFIG.URL, SOCKET_CONFIG.OPTIONS);
    socket.on('update', (payload) => {
      if (payload.type === 'medical' && payload.extra?.status === 'medical_updated') {
        setNotifyMsg(`New medical report from ${payload.extra.doctor_name}!`);
        fetchMedicalRecords();
      }
    });
    return () => socket.disconnect();
  }, [user]);

  const reportAccident = async (e) => {
    e.preventDefault();
    setLoading(true);
    setNotifyMsg('');
    try {
      const res = await fetch(API_ENDPOINTS.ACCIDENTS, {
        method: 'POST',
        headers: getHeaders(),
        body: JSON.stringify({
          occ_time: formData.occ_time.replace('T', ' ').slice(0, 19),
          lat: parseFloat(formData.lat),
          lng: parseFloat(formData.lng),
          severity: formData.severity,
        }),
      });
      const data = await res.json();
      if (data.message) {
        setNotifyMsg('Accident reported successfully. Admin will be notified.');
        fetchAccidents();
      } else {
        setNotifyMsg(data.error || 'Failed to report');
      }
    } catch (e) {
      setNotifyMsg('Network error');
    }
    setLoading(false);
  };

  const payFee = async (recordId, amount) => {
    const method = paymentMethod[recordId] || 'card';
    setLoading(true);
    setNotifyMsg('');
    try {
      const res = await fetch(API_ENDPOINTS.PAYMENTS, {
        method: 'POST',
        headers: getHeaders(),
        body: JSON.stringify({
          record_id: recordId,
          amount: amount,
          payment_method: method,
          transaction_id: transactionIds[recordId] || ''
        }),
      });
      const data = await res.json();
      if (data.message) {
        setNotifyMsg(`Payment successful via ${method}! You can now download your report.`);
        fetchMedicalRecords();
      } else {
        setNotifyMsg(data.error || 'Payment failed');
      }
    } catch (e) {
      setNotifyMsg('Network error');
    }
    setLoading(false);
  };

  const downloadRecord = (record) => {
    const content = `MEDICAL RECORD #${record.record_id}\nAccident #${record.accident_id}\nDoctor: ${record.doctor_name} (${record.specialization})\n\nREPORT:\n${record.report_text}\n\nPRESCRIPTION:\n${record.prescription}`;
    const element = document.createElement("a");
    const file = new Blob([content], { type: 'text/plain' });
    element.href = URL.createObjectURL(file);
    element.download = `medical_record_${record.record_id}.txt`;
    document.body.appendChild(element);
    element.click();
  };

  if (authLoading || !user) return <div className="loading">Loading...</div>;

  return (
    <div className="dashboard">
      <header className="dashboard-header">
        <h1>Report Accident</h1>
        <div className="header-actions">
          <span className="user-badge">{user.name} ({user.role})</span>
          <button onClick={() => { logout(); navigate('/'); }}>Logout</button>
          {isAdmin && <button onClick={() => navigate('/admin')} className="secondary">Admin</button>}
        </div>
      </header>

      <div className="dashboard-content">
        <section className="card map-section">
          <h2>Live Map</h2>
          <LiveMap center={[parseFloat(formData.lat) || 23.7808, parseFloat(formData.lng) || 90.4071]} zoom={13} />
        </section>

        <section className="card">
          <h2>Report Accident</h2>
          <p className="card-desc">Report where an accident occurred. Admin will dispatch ambulance and alert hospitals/police.</p>
          <form onSubmit={reportAccident} className="report-form">
            <div className="form-row">
              <label>Latitude</label>
              <input type="number" step="any" value={formData.lat} onChange={(e) => setFormData((d) => ({ ...d, lat: e.target.value }))} required />
            </div>
            <div className="form-row">
              <label>Longitude</label>
              <input type="number" step="any" value={formData.lng} onChange={(e) => setFormData((d) => ({ ...d, lng: e.target.value }))} required />
            </div>
            <div className="form-row">
              <label>Occurrence Time</label>
              <input type="datetime-local" value={formData.occ_time} onChange={(e) => setFormData((d) => ({ ...d, occ_time: e.target.value }))} required />
            </div>
            <div className="form-row">
              <label>Severity</label>
              <select value={formData.severity} onChange={(e) => setFormData((d) => ({ ...d, severity: e.target.value }))}>
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
              </select>
            </div>
            <button type="submit" disabled={loading}>{loading ? 'Reporting...' : 'Report Accident'}</button>
          </form>
          {notifyMsg && <p className={`notify ${notifyMsg.includes('success') ? 'success' : 'error'}`}>{notifyMsg}</p>}
        </section>
        <section className="card">
          <h2>My Reported Accidents</h2>
          <ul className="accident-list">
            {accidents.slice(0, 10).map((a) => (
              <li key={a.accident_id}>
                <strong>#{a.accident_id}</strong> {a.occ_time} – {a.severity} – Status: <span className={`status-${a.status}`}>{a.status}</span>
              </li>
            ))}
          </ul>
        </section>

        <section className="card">
          <h2>My Medical Records</h2>
          <div className="medical-records-list">
            {medicalRecords.length === 0 && <p className="card-desc">No medical records available yet.</p>}
            {medicalRecords.map((r) => (
              <div key={r.record_id} className="medical-record-item card">
                <h3>Record #{r.record_id} (Accident #{r.accident_id})</h3>
                <p><strong>Doctor:</strong> {r.doctor_name} ({r.specialization})</p>
                <p><strong>Fee:</strong> ৳{r.fee}</p>
                <p><strong>Payment Status:</strong> <span className={`status-${r.payment_status}`}>{r.payment_status}</span></p>

                <div className="record-actions">
                  {r.payment_status === 'pending' ? (
                    <div className="payment-ctrl">
                      <div className="bkash-info">
                        <strong>bKash:</strong> +8801796016461
                      </div>
                      <select
                        value={paymentMethod[r.record_id] || 'bkash'}
                        onChange={(e) => setPaymentMethod(prev => ({ ...prev, [r.record_id]: e.target.value }))}
                        className="payment-select"
                      >
                        <option value="bkash">bKash (Online)</option>
                        <option value="cash">Cash on Hospital</option>
                      </select>
                      {(paymentMethod[r.record_id] || 'bkash') === 'bkash' && (
                        <input
                          type="text"
                          placeholder="Enter Transaction ID (e.g. TRX123)"
                          value={transactionIds[r.record_id] || ''}
                          onChange={(e) => setTransactionIds(prev => ({ ...prev, [r.record_id]: e.target.value }))}
                          className="txn-input"
                        />
                      )}
                      <button className="small" onClick={() => payFee(r.record_id, r.fee)} disabled={loading}>
                        {loading ? 'Processing...' : `Pay Fee (৳${r.fee})`}
                      </button>
                    </div>
                  ) : (
                    <button className="small secondary" onClick={() => downloadRecord(r)}>
                      Download Report & Prescription
                    </button>
                  )}
                </div>
              </div>
            ))}
          </div>
        </section>
      </div >
    </div >
  );
}
