import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';

// ─── CONFIG ───────────────────────────────────────────────────────────────────
export const API_BASE_URL = 'http://172.20.10.5:8000/api';

export const MAPBOX_TOKEN =
  'YOUR_MAPBOX_TOKEN_HERE';

const api = axios.create({
  baseURL: API_BASE_URL,
  timeout: 15000,
  headers: { 'Content-Type': 'application/json' },
});

// ─── PASSENGER SESSION ────────────────────────────────────────────────────────
const SESSION_KEY = 'bebaride_passenger_session';

export const savePassengerSession = async (passenger) => {
  await AsyncStorage.setItem(SESSION_KEY, JSON.stringify(passenger));
};

export const getPassengerSession = async () => {
  const raw = await AsyncStorage.getItem(SESSION_KEY);
  return raw ? JSON.parse(raw) : null;
};

export const clearPassengerSession = async () => {
  await AsyncStorage.removeItem(SESSION_KEY);
};

// ─── AUTH API ─────────────────────────────────────────────────────────────────
export async function requestOTP(phone) {
  const { data } = await axios.post(`${API_BASE_URL}/auth/request_otp.php`, { phone });
  return data;
}

export async function verifyOTP(phone, code) {
  const { data } = await axios.post(`${API_BASE_URL}/auth/verify_otp.php`, { phone, code });
  return data;
}

export async function updateProfile(token, name, email) {
  const { data } = await axios.post(`${API_BASE_URL}/auth/update_profile.php`, { token, name, email });
  return data;
}

export async function getRideHistory(token) {
  const { data } = await axios.get(`${API_BASE_URL}/auth/ride_history.php`, { params: { token } });
  return data;
}

// ─── PRICING ──────────────────────────────────────────────────────────────────
/**
 * Fetch all taxi category pricing + surge/event multipliers from the backend
 */
export async function getPricing() {
  const response = await api.get('/get_pricing.php');
  return response.data;
}

/**
 * Calculate the estimated fare for a given category and route
 * @param {Object} category - category object from getPricing()
 * @param {number} distanceKm
 * @param {number} durationMinutes
 * @param {number} finalMultiplier - surge × event multiplier
 */
export function calculateFare(category, distanceKm, durationMinutes, finalMultiplier = 1.0) {
  const baseFare = parseFloat(category.base_fare || 0);
  const distanceComponent = distanceKm * parseFloat(category.price_per_km || 0);
  const timeComponent = durationMinutes * parseFloat(category.waiting_time_rate || 0);
  const rawTotal = baseFare + distanceComponent + timeComponent;
  return Math.max(50, Math.round(rawTotal * finalMultiplier));
}

// ─── GEOCODING ────────────────────────────────────────────────────────────────
/**
 * Autocomplete search using Mapbox Geocoding API (Kenya-scoped)
 */
export async function searchPlaces(query) {
  if (!query || query.trim().length < 2) return [];
  const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(
    query
  )}.json?access_token=${MAPBOX_TOKEN}&autocomplete=true&limit=6&country=KE&types=address,poi,place`;
  const response = await axios.get(url);
  return response.data.features || [];
}

/**
 * Reverse geocode a coordinate to get a human-readable address
 */
export async function reverseGeocode(latitude, longitude) {
  const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${longitude},${latitude}.json?access_token=${MAPBOX_TOKEN}&types=address,poi,place&limit=1`;
  const response = await axios.get(url);
  const features = response.data.features || [];
  return features.length > 0 ? features[0].place_name : `${latitude.toFixed(4)}, ${longitude.toFixed(4)}`;
}

// ─── ROUTING ──────────────────────────────────────────────────────────────────
/**
 * Get driving route between two coordinates using Mapbox Directions API
 * Returns { distanceKm, durationMinutes, coordinates (for polyline) }
 */
export async function getRoute(pickupLng, pickupLat, dropoffLng, dropoffLat) {
  const url = `https://api.mapbox.com/directions/v5/mapbox/driving/${pickupLng},${pickupLat};${dropoffLng},${dropoffLat}?access_token=${MAPBOX_TOKEN}&overview=full&geometries=geojson`;
  const response = await axios.get(url);
  const routes = response.data.routes;
  if (!routes || routes.length === 0) throw new Error('No route found.');
  const route = routes[0];
  // Decode GeoJSON coordinates for the polyline
  const coords = route.geometry.coordinates.map(([lng, lat]) => ({
    latitude: lat,
    longitude: lng,
  }));
  return {
    distanceKm: route.distance / 1000,
    durationMinutes: route.duration / 60,
    coordinates: coords,
  };
}

// ─── BOOKING ──────────────────────────────────────────────────────────────────
/**
 * Submit a taxi booking to the DriveNow backend
 */
export async function submitBooking(bookingData) {
  const response = await api.post('/submit_booking.php', bookingData);
  return response.data;
}

// ─── M-PESA ───────────────────────────────────────────────────────────────────
export async function initiateMpesaPayment(phone, amount, bookingId) {
  const { data } = await axios.post(`${API_BASE_URL}/mpesa/stk_push.php`, {
    phone, amount, booking_id: bookingId,
  });
  return data;
}

export async function checkPaymentStatus(checkoutRequestId) {
  const { data } = await axios.get(`${API_BASE_URL}/mpesa/check_payment.php`, {
    params: { checkout_request_id: checkoutRequestId },
  });
  return data;
}

// ─── RATINGS ──────────────────────────────────────────────────────────────────
export async function submitRating(token, bookingId, rating, comment = '') {
  const { data } = await axios.post(`${API_BASE_URL}/ratings/submit_rating.php`, {
    token, booking_id: bookingId, rating, comment,
  });
  return data;
}
