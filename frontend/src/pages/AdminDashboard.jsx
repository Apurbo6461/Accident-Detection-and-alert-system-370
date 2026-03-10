import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import LiveMap from '../components/LiveMap';
import { API_ENDPOINTS, SOCKET_CONFIG } from '../config/api';
import { io } from 'socket.io-client';
import './Dashboard.css';

export default function AdminDashboard() {
  const { user, loading: authLoading, logout, getHeaders, isAdmin } = useAuth();
  const navigate = useNavigate();
  const [accidents, setAccidents] = useState([]);
  const [hospitals, setHospitals] = useState([]);
  const [policeStations, setPoliceStations] = useState([]);
  const [ambulances, setAmbulances] = useState([]);
  const [doctors, setDoctors] = useState([]);
  const [selectedAccident, setSelectedAccident] = useState(null);
  const [nearestHospitals, setNearestHospitals] = useState([]);
  const [nearestPolice, setNearestPolice] = useState([]);
  const [notifyMsg, setNotifyMsg] = useState('');
  const [loading, setLoading] = useState(false);

  useEffect(() => {
    if (!authLoading && !user) navigate('/login', { replace: true });
    if (!authLoading && user && !isAdmin) navigate('/user', { replace: true });
  }, [user, authLoading, isAdmin, navigate]);

  const fetchAll = async () => {
    try {
      const [accRes, hosRes, polRes, ambRes, docRes] = await Promise.all([
        fetch(API_ENDPOINTS.ACCIDENTS, { headers: getHeaders() }),
        fetch(API_ENDPOINTS.HOSPITALS, { headers: getHeaders() }),
        fetch(API_ENDPOINTS.POLICE_STATIONS, { headers: getHeaders() }),
        fetch(API_ENDPOINTS.ADMIN('ambulances'), { headers: getHeaders() }),
        fetch(API_ENDPOINTS.DOCTORS, { headers: getHeaders() }),
      ]);
      const [accData, hosData, polData, ambData, docData] = await Promise.all([
        accRes.json(),
        hosRes.json(),
        polRes.json(),
        ambRes.json(),
        docRes.json()
      ]);
      setAccidents(Array.isArray(accData) ? accData : []);
      setHospitals(Array.isArray(hosData) ? hosData : []);
      setPoliceStations(Array.isArray(polData) ? polData : []);
      setAmbulances(Array.isArray(ambData) ? ambData : []);
      setDoctors(Array.isArray(docData) ? docData : []);
    } catch (e) {
      console.error(e);
    }
  };

  useEffect(() => {
    if (user && isAdmin) fetchAll();
  }, [user, isAdmin]);

  useEffect(() => {
    const t = setInterval(() => user && isAdmin && fetchAll(), 10000);
    return () => clearInterval(t);
  }, [user, isAdmin]);

  useEffect(() => {
    if (!user || !isAdmin) return;
    const socket = io(SOCKET_CONFIG.URL, SOCKET_CONFIG.OPTIONS);
    socket.on('update', (payload) => {
      if (payload.type === 'medical') {
        setNotifyMsg(`Medical update for Accident #${payload.id} by ${payload.extra?.doctor_name || 'Doctor'}`);
        fetchAll(); // Refresh doctor list/assignments
      }
    });
    return () => socket.disconnect();
  }, [user, isAdmin]);

  const loadNearest = async (acc) => {
    setSelectedAccident(acc);
    if (!acc) return;
    try {
      const [hRes, pRes] = await Promise.all([
        fetch(API_ENDPOINTS.HOSPITALS_NEAREST(acc.lat, acc.lng), { headers: getHeaders() }),
        fetch(API_ENDPOINTS.POLICE_NEAREST(acc.lat, acc.lng), { headers: getHeaders() }),
      ]);
      const hData = await hRes.json();
      const pData = await pRes.json();
      setNearestHospitals(hData.nearest || []);
      setNearestPolice(pData.nearest || []);
    } catch (e) {
      setNearestHospitals([]);
      setNearestPolice([]);
    }
  };

  const apiPost = async (action, body = {}) => {
    setLoading(true);
    setNotifyMsg('');
    try {
      const res = await fetch(API_ENDPOINTS.ADMIN(action), {
        method: 'POST',
        headers: getHeaders(),
        body: JSON.stringify(body),
      });
      const data = await res.json();
      if (data.message) {
        setNotifyMsg(data.message);
        fetchAll();
        if (selectedAccident) loadNearest(selectedAccident);
      } else {
        setNotifyMsg(data.error || 'Failed');
      }
    } catch (e) {
      setNotifyMsg('Network error');
    }
    setLoading(false);
  };

  const dispatchAmbulance = (ambulanceId) => {
    if (!selectedAccident) return;
    apiPost('dispatch', { accident_id: selectedAccident.accident_id, ambulance_id: ambulanceId, eta_minutes: 15 });
  };

  const alertHospitals = () => {
    if (!selectedAccident) return;
    apiPost('alert_hospitals', { accident_id: selectedAccident.accident_id });
  };

  const alertPolice = () => {
    if (!selectedAccident) return;
    apiPost('alert_police', { accident_id: selectedAccident.accident_id });
  };

  const assignDoctor = (doctorId) => {
    if (!selectedAccident) return;
    apiPost('assign_doctor', { accident_id: selectedAccident.accident_id, doctor_id: doctorId });
  };

  const updateStatus = (status) => {
    if (!selectedAccident) return;
    apiPost('update_accident', { accident_id: selectedAccident.accident_id, status });
  };

  if (authLoading || !user || !isAdmin) return <div className="loading">Loading...</div>;

  return (
    <div className="dashboard">
      <header className="dashboard-header">
        <h1>Admin Dashboard</h1>
        <div className="header-actions">
          <span className="user-badge admin">{user.name} (Admin)</span>
          <button onClick={() => navigate('/user')} className="secondary">User View</button>
          <button onClick={() => { logout(); navigate('/'); }}>Logout</button>
        </div>
      </header>

      {notifyMsg && <div className={`global-notify ${notifyMsg.includes('Failed') ? 'error' : 'success'}`}>{notifyMsg}</div>}

      <div className="dashboard-content admin-grid">
        <section className="card map-section span-2">
          <h2>Live Map & Accidents</h2>
          <LiveMap center={selectedAccident ? [selectedAccident.lat, selectedAccident.lng] : [23.7808, 90.4071]} zoom={13} />
        </section>

        <section className="card">
          <h2>Accidents</h2>
          <ul className="accident-list selectable">
            {accidents.map((a) => (
              <li
                key={a.accident_id}
                className={selectedAccident?.accident_id === a.accident_id ? 'selected' : ''}
                onClick={() => loadNearest(a)}
              >
                <strong>#{a.accident_id}</strong> {a.occ_time?.slice(0, 16)}<br />
                <small>{a.severity} – {a.status}</small>
              </li>
            ))}
          </ul>
        </section>

        {selectedAccident && (
          <section className="card actions-panel">
            <h2>Actions for Accident #{selectedAccident.accident_id}</h2>
            <p className="card-desc">Location: {selectedAccident.lat}, {selectedAccident.lng}</p>

            <div className="action-group">
              <h3>Alert Hospitals</h3>
              <button onClick={alertHospitals} disabled={loading}>Alert Nearest Hospitals</button>
              {nearestHospitals.length > 0 && (
                <ul className="nearest-list">
                  {nearestHospitals.map((h) => (
                    <li key={h.hospital_id}>{h.name} – {Math.round(h.distance_m)}m</li>
                  ))}
                </ul>
              )}
            </div>

            <div className="action-group">
              <h3>Alert Police</h3>
              <button onClick={alertPolice} disabled={loading}>Alert Nearest Police Stations</button>
              {nearestPolice.length > 0 && (
                <ul className="nearest-list">
                  {nearestPolice.map((p) => (
                    <li key={p.station_id}>{p.name} – {Math.round(p.distance_m)}m</li>
                  ))}
                </ul>
              )}
            </div>

            <div className="action-group">
              <h3>Dispatch Ambulance</h3>
              <select onChange={(e) => e.target.value && dispatchAmbulance(parseInt(e.target.value))} disabled={loading}>
                <option value="">Select ambulance</option>
                {ambulances.filter((a) => a.status === 'available').map((a) => (
                  <option key={a.ambulance_id} value={a.ambulance_id}>{a.plate} ({a.hospital_name})</option>
                ))}
              </select>
              {ambulances.filter((a) => a.status === 'available').length === 0 && <small>No available ambulances</small>}
            </div>

            <div className="action-group">
              <h3>Assign Doctor</h3>
              <select onChange={(e) => e.target.value && assignDoctor(parseInt(e.target.value))} disabled={loading}>
                <option value="">Select doctor</option>
                {doctors.map((d) => (
                  <option key={d.doctor_id} value={d.doctor_id}>{d.doctor_name} ({d.specialization}) - {d.hospital_name}</option>
                ))}
              </select>
            </div>

            <div className="action-group">
              <h3>Update Status</h3>
              <div className="status-buttons">
                {['reported', 'alerted', 'ambulance_assigned', 'resolved', 'closed'].map((s) => (
                  <button key={s} className="small" onClick={() => updateStatus(s)} disabled={loading}>{s}</button>
                ))}
              </div>
            </div>
          </section>
        )}
      </div>
    </div>
  );
}
