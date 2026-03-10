// API Configuration - URLs via environment variables
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000';
const SOCKET_URL = import.meta.env.VITE_SOCKET_URL || 'http://localhost:4000';

export const API_ENDPOINTS = {
  AUTH: `${API_BASE_URL}/backend/auth.php`,
  ACCIDENTS: `${API_BASE_URL}/backend/accidents.php`,
  HOSPITALS: `${API_BASE_URL}/backend/hospitals.php`,
  HOSPITALS_NEAREST: (lat, lng) => `${API_BASE_URL}/backend/hospitals.php?lat=${lat}&lng=${lng}`,
  POLICE_STATIONS: `${API_BASE_URL}/backend/police-stations.php`,
  POLICE_NEAREST: (lat, lng) => `${API_BASE_URL}/backend/police-stations.php?lat=${lat}&lng=${lng}`,
  NOTIFICATIONS: `${API_BASE_URL}/backend/notifications.php`,
  ADMIN: (action) => `${API_BASE_URL}/backend/admin.php?action=${action}`,
  ADMIN_POST: (action) => `${API_BASE_URL}/backend/admin.php?action=${action}`,
  DOCTORS: `${API_BASE_URL}/backend/doctors.php`,
  MEDICAL: `${API_BASE_URL}/backend/medical.php`,
  MEDICAL_ACTION: (action) => `${API_BASE_URL}/backend/medical.php?action=${action}`,
  PAYMENTS: `${API_BASE_URL}/backend/payments.php`,
};

export const SOCKET_CONFIG = {
  URL: SOCKET_URL,
  OPTIONS: { transports: ['websocket', 'polling'] },
};

export { API_BASE_URL, SOCKET_URL };
