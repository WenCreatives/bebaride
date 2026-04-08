import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';

export const API_BASE = 'http://172.20.10.5:8000/api';

// ─── Auth helpers ──────────────────────────────────────────
export const saveSession = async (driver) => {
  await AsyncStorage.setItem('driver_session', JSON.stringify(driver));
};

export const getSession = async () => {
  const raw = await AsyncStorage.getItem('driver_session');
  return raw ? JSON.parse(raw) : null;
};

export const clearSession = async () => {
  await AsyncStorage.removeItem('driver_session');
};

// ─── API calls ─────────────────────────────────────────────
export const driverLogin = async (phone, password) => {
  const { data } = await axios.post(`${API_BASE}/driver_login.php`, { phone, password });
  return data;
};

export const fetchBookings = async (driver_id, token) => {
  const { data } = await axios.get(`${API_BASE}/driver_bookings.php`, {
    params: { driver_id, token },
    timeout: 8000,
  });
  return data;
};

export const acceptBooking = async (driver_id, token, booking_id) => {
  const { data } = await axios.post(`${API_BASE}/accept_booking.php`, {
    driver_id, token, booking_id,
  });
  return data;
};

export const updateBookingStatus = async (driver_id, token, booking_id, status, lat = null, lng = null) => {
  const { data } = await axios.post(`${API_BASE}/update_booking_status.php`, {
    driver_id, token, booking_id, status, lat, lng,
  });
  return data;
};

export const fetchEarnings = async (driver_id, token, period = 'today') => {
  const { data } = await axios.get(`${API_BASE}/driver_earnings.php`, {
    params: { driver_id, token, period },
  });
  return data;
};
