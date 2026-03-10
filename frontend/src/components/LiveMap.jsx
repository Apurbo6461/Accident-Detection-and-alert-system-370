import React, { useEffect, useState, useRef } from 'react';
import { MapContainer, TileLayer, Marker, Popup } from 'react-leaflet';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { io } from 'socket.io-client';
import { SOCKET_CONFIG, API_ENDPOINTS } from '../config/api';
import { useAuth } from '../context/AuthContext';

// Fix Leaflet's broken default marker icons in Vite (asset URL handling issue)
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
  iconRetinaUrl: markerIcon2x,
  iconUrl: markerIcon,
  shadowUrl: markerShadow,
});

// Use divIcon for markers
const ambulanceIcon = L.divIcon({
  html: '<div style="font-size:24px;text-align:center;filter:drop-shadow(0 0 2px black)">🚑</div>',
  className: 'ambulance-marker',
  iconSize: [32, 32],
  iconAnchor: [16, 16],
});

const accidentIcon = L.divIcon({
  html: '<div style="font-size:24px;text-align:center;filter:drop-shadow(0 0 2px black)">⚠️</div>',
  className: 'accident-marker',
  iconSize: [32, 32],
  iconAnchor: [16, 16],
});

const policeIcon = L.divIcon({
  html: '<div style="font-size:24px;text-align:center;filter:drop-shadow(0 0 2px black)">👮</div>',
  className: 'police-marker',
  iconSize: [32, 32],
  iconAnchor: [16, 16],
});

export default function LiveMap({ center = [23.7808, 90.4071], zoom = 13 }) {
  const [ambulances, setAmbulances] = useState({});
  const [accidents, setAccidents] = useState({});
  const [policeStations, setPoliceStations] = useState({});
  const { getHeaders, user } = useAuth();
  const socketRef = useRef(null);

  const fetchInitialData = async () => {
    if (!user) return;
    try {
      const headers = getHeaders();
      const [accRes, ambRes, polRes] = await Promise.all([
        fetch(API_ENDPOINTS.ACCIDENTS, { headers }),
        fetch(API_ENDPOINTS.ADMIN('ambulances'), { headers }),
        fetch(API_ENDPOINTS.POLICE_STATIONS, { headers })
      ]);
      const accData = await accRes.json();
      const ambData = await ambRes.json();
      const polData = await polRes.json();

      if (Array.isArray(accData)) {
        const accMap = {};
        accData.forEach(a => {
          if (a.status !== 'closed' && a.status !== 'resolved') {
            accMap[a.accident_id] = a;
          }
        });
        setAccidents(accMap);
      }

      if (Array.isArray(ambData)) {
        const ambMap = {};
        ambData.forEach(a => {
          if (a.lat && a.lng) {
            ambMap[a.ambulance_id] = {
              id: a.ambulance_id,
              lat: parseFloat(a.lat),
              lng: parseFloat(a.lng),
              status: a.status,
              plate: a.plate,
              hospital_name: a.hospital_name
            };
          }
        });
        setAmbulances(ambMap);
      }

      if (Array.isArray(polData)) {
        const polMap = {};
        polData.forEach(p => {
          polMap[p.station_id] = p;
        });
        setPoliceStations(polMap);
      }
    } catch (e) {
      console.error("Error fetching map data", e);
    }
  };

  useEffect(() => {
    if (user) fetchInitialData();
  }, [user]);

  useEffect(() => {
    const socket = io(SOCKET_CONFIG.URL, SOCKET_CONFIG.OPTIONS);
    socketRef.current = socket;

    socket.on('connect', () => {
      console.log('Connected to realtime server', socket.id);
    });

    socket.on('update', (payload) => {
      console.log('Realtime update received:', payload);
      if (payload.type === 'ambulance') {
        const newLat = parseFloat(payload.lat);
        const newLng = parseFloat(payload.lng);
        const ambId = payload.id;

        setAmbulances((prev) => {
          const prevAmb = prev[ambId];

          // If the ambulance is already at this position, just update status/extra
          if (prevAmb && prevAmb.lat === newLat && prevAmb.lng === newLng) {
            return {
              ...prev,
              [ambId]: { ...prevAmb, status: payload.status, ...payload.extra }
            };
          }

          // If it's a movement update and we have a previous position, animate it
          if (prevAmb) {
            const startLat = prevAmb.lat;
            const startLng = prevAmb.lng;
            const duration = 5000; // 5 seconds animation
            const startTime = performance.now();

            const animate = (time) => {
              const elapsed = time - startTime;
              const progress = Math.min(elapsed / duration, 1);

              // Standard quadratic easing for smoother look
              const easeOutQuad = t => t * (2 - t);
              const easedProgress = easeOutQuad(progress);

              const currentLat = startLat + (newLat - startLat) * easedProgress;
              const currentLng = startLng + (newLng - startLng) * easedProgress;

              setAmbulances(curr => {
                if (!curr[ambId]) return curr;
                return {
                  ...curr,
                  [ambId]: {
                    ...curr[ambId],
                    lat: currentLat,
                    lng: currentLng,
                    status: payload.status,
                    ...payload.extra
                  }
                };
              });

              if (progress < 1) {
                requestAnimationFrame(animate);
              }
            };
            requestAnimationFrame(animate);
            return prev; // Animation will update the state
          }

          // Default: just update (e.g., initial load or teleport if no prev state)
          return {
            ...prev,
            [ambId]: {
              id: ambId,
              lat: newLat,
              lng: newLng,
              status: payload.status,
              ...payload.extra
            },
          };
        });
      }
      else if (payload.type === 'accident') {
        if (payload.status === 'closed' || payload.status === 'resolved') {
          setAccidents((prev) => {
            const next = { ...prev };
            delete next[payload.id];
            return next;
          });
        } else {
          setAccidents((prev) => ({
            ...prev,
            [payload.id]: {
              ...prev[payload.id],
              accident_id: payload.id,
              lat: payload.lat,
              lng: payload.lng,
              status: payload.status,
              severity: payload.severity || 'medium'
            }
          }));
        }
      } else if (payload.type === 'medical') {
        setAccidents((prev) => ({
          ...prev,
          [payload.id]: {
            ...prev[payload.id],
            accident_id: payload.id,
            status: 'medical_updated',
            doctor_name: payload.extra?.doctor_name
          }
        }));
      } else if (payload.type === 'police') {
        // Highlight police station if needed, or just refresh list
        setAccidents((prev) => ({
          ...prev,
          [payload.id]: {
            ...prev[payload.id],
            status: 'police_notified'
          }
        }));
      }
    });

    socket.on('disconnect', () => console.log('Socket disconnected'));

    return () => {
      socket.disconnect();
    };
  }, []);

  return (
    <MapContainer
      center={center}
      zoom={zoom}
      style={{ height: '500px', width: '100%', borderRadius: '8px' }}
      scrollWheelZoom={true}
    >
      <TileLayer
        attribution='&copy; OpenStreetMap contributors'
        url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
      />

      {/* Render Accident Markers */}
      {Object.values(accidents).map((a) => (
        <Marker key={`acc-${a.accident_id}`} position={[a.lat, a.lng]} icon={accidentIcon}>
          <Popup>
            <div>
              <b style={{ color: 'red' }}>Accident #{a.accident_id}</b>
              <br />
              Severity: <b>{a.severity}</b>
              <br />
              Status: <span style={{ textTransform: 'capitalize' }}>{a.status}</span>
              {a.doctor_name && (
                <>
                  <br />
                  Assigned Doctor: <b>{a.doctor_name}</b>
                </>
              )}
            </div>
          </Popup>
        </Marker>
      ))}

      {/* Render Ambulance Markers */}
      {Object.values(ambulances).map((a) => (
        <Marker key={`amb-${a.id}`} position={[a.lat, a.lng]} icon={ambulanceIcon}>
          <Popup>
            <div>
              <b style={{ color: 'blue' }}>Ambulance {a.plate ? `(${a.plate})` : `#${a.id}`}</b>
              <br />
              {a.hospital_name && <><small>From: {a.hospital_name}</small><br /></>}
              Status: <span style={{ fontWeight: 'bold', color: a.status === 'available' ? 'green' : (a.status === 'on-duty' ? 'orange' : 'red') }}>{a.status}</span>
              <br />
              {a.eta_minutes && (
                <>
                  ETA: <b>{a.eta_minutes} min</b>
                  <br />
                </>
              )}
            </div>
          </Popup>
        </Marker>
      ))}

      {/* Render Police Markers */}
      {Object.values(policeStations).map((p) => (
        <Marker key={`pol-${p.station_id}`} position={[p.lat, p.lng]} icon={policeIcon}>
          <Popup>
            <div>
              <b style={{ color: 'green' }}>{p.name}</b>
              <br />
              Contact: {p.phone}
              <br />
              Status: Active
            </div>
          </Popup>
        </Marker>
      ))}
    </MapContainer>
  );
}

