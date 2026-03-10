import { useState, useEffect } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { API_ENDPOINTS } from '../config/api';
import './Dashboard.css';

export default function DoctorDashboard() {
    const { user, loading: authLoading, logout, getHeaders } = useAuth();
    const navigate = useNavigate();
    const [assignments, setAssignments] = useState([]);
    const [selectedAccident, setSelectedAccident] = useState(null);
    const [reportData, setReportData] = useState({ report_text: '', prescription: '', fee: 1000 });
    const [treatmentHistory, setTreatmentHistory] = useState([]);
    const [notifyMsg, setNotifyMsg] = useState('');
    const [loading, setLoading] = useState(false);

    useEffect(() => {
        if (!authLoading && (!user || user.role !== 'doctor')) navigate('/login', { replace: true });
    }, [user, authLoading, navigate]);

    const fetchAssignments = async () => {
        try {
            const res = await fetch(API_ENDPOINTS.MEDICAL_ACTION('doctor_assignments'), { headers: getHeaders() });
            const data = await res.json();
            setAssignments(Array.isArray(data) ? data : []);
        } catch (e) {
            console.error(e);
        }
    };

    useEffect(() => {
        if (user && user.role === 'doctor') {
            fetchAssignments();
            fetchHistory();
        }
    }, [user]);

    const fetchHistory = async () => {
        try {
            const res = await fetch(API_ENDPOINTS.MEDICAL_ACTION('patient_records'), { headers: getHeaders() });
            const data = await res.json();
            setTreatmentHistory(Array.isArray(data) ? data : []);
        } catch (e) {
            console.error(e);
        }
    };

    const submitRecord = async (e) => {
        e.preventDefault();
        if (!selectedAccident) return;
        setLoading(true);
        setNotifyMsg('');
        try {
            const res = await fetch(API_ENDPOINTS.MEDICAL, {
                method: 'POST',
                headers: getHeaders(),
                body: JSON.stringify({
                    accident_id: selectedAccident.accident_id,
                    ...reportData
                }),
            });
            const data = await res.json();
            if (data.message) {
                setNotifyMsg('Medical record submitted successfully!');
                setSelectedAccident(null);
                setReportData({ report_text: '', prescription: '', fee: 1000 });
                fetchAssignments();
                fetchHistory();
            } else {
                setNotifyMsg(data.error || 'Failed to submit');
            }
        } catch (e) {
            setNotifyMsg('Network error');
        }
        setLoading(false);
    };

    if (authLoading || !user || user.role !== 'doctor') return <div className="loading">Loading...</div>;

    return (
        <div className="dashboard">
            <header className="dashboard-header">
                <h1>Doctor Dashboard</h1>
                <div className="header-actions">
                    <span className="user-badge doctor">{user.name} (Doctor)</span>
                    <button onClick={() => { logout(); navigate('/'); }}>Logout</button>
                </div>
            </header>

            {notifyMsg && <div className={`global-notify ${notifyMsg.includes('Failed') || notifyMsg.includes('error') ? 'error' : 'success'}`}>{notifyMsg}</div>}

            <div className="dashboard-content admin-grid">
                <section className="card">
                    <h2>Assigned Accidents</h2>
                    <ul className="accident-list selectable">
                        {assignments.length === 0 && <p>No active assignments.</p>}
                        {assignments.map((a) => (
                            <li
                                key={a.assignment_id}
                                className={selectedAccident?.accident_id === a.accident_id ? 'selected' : ''}
                                onClick={() => setSelectedAccident(a)}
                            >
                                <strong>Accident #{a.accident_id}</strong><br />
                                <small>Time: {a.occ_time?.slice(0, 16)}</small><br />
                                <small>Location: {a.lat}, {a.lng}</small><br />
                                <span className={`status-${a.status}`}>{a.status}</span>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="card">
                    <h2>Medical Report & Prescription</h2>
                    {selectedAccident ? (
                        <form onSubmit={submitRecord} className="report-form">
                            <p>Reporting for Accident <strong>#{selectedAccident.accident_id}</strong></p>
                            <div className="form-row">
                                <label>Report/Diagnosis</label>
                                <textarea
                                    value={reportData.report_text}
                                    onChange={(e) => setReportData(d => ({ ...d, report_text: e.target.value }))}
                                    required
                                    rows="4"
                                />
                            </div>
                            <div className="form-row">
                                <label>Prescription</label>
                                <textarea
                                    value={reportData.prescription}
                                    onChange={(e) => setReportData(d => ({ ...d, prescription: e.target.value }))}
                                    required
                                    rows="4"
                                />
                            </div>
                            <div className="form-row">
                                <label>Consultation Fee (৳)</label>
                                <input
                                    type="number"
                                    value={reportData.fee}
                                    onChange={(e) => setReportData(d => ({ ...d, fee: e.target.value }))}
                                    required
                                />
                            </div>
                            <button type="submit" disabled={loading}>{loading ? 'Submitting...' : 'Submit Medical Record'}</button>
                            <button type="button" className="secondary" onClick={() => setSelectedAccident(null)}>Cancel</button>
                        </form>
                    ) : (
                        <p className="card-desc">Select an accident from the list to provide medical assistance.</p>
                    )}
                </section>

                <section className="card span-2">
                    <h2>Your Treatment History</h2>
                    <div className="history-list">
                        {treatmentHistory.length === 0 && <p>No previous treatments found.</p>}
                        {treatmentHistory.map((h) => (
                            <div key={h.record_id} className="history-item">
                                <div className="history-header">
                                    <strong>Accident #{h.accident_id}</strong>
                                    <span>৳{h.fee} – <span className={`status-${h.payment_status}`}>{h.payment_status}</span></span>
                                </div>
                                <div className="history-body">
                                    <p><strong>Diagnosis:</strong> {h.report_text}</p>
                                    <p><strong>Prescription:</strong> {h.prescription}</p>
                                    <small>Date: {h.created_at}</small>
                                </div>
                            </div>
                        ))}
                    </div>
                </section>
            </div>
        </div>
    );
}
