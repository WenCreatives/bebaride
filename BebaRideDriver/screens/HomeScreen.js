import React, { useState, useEffect, useRef, useCallback } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity, StatusBar,
  Animated, Modal, Alert, AppState,
} from 'react-native';
import MapView, { Marker, PROVIDER_GOOGLE } from 'react-native-maps';
import * as Location from 'expo-location';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS, DEFAULT_COORDS } from '../constants/theme';
import { fetchBookings, clearSession } from '../services/api';
import IncomingBookingModal from './IncomingBookingScreen';

const POLL_INTERVAL = 10000; // 10 seconds

export default function HomeScreen({ navigation, route }) {
  const driver = route.params?.driver;

  const [online, setOnline]               = useState(false);
  const [userLocation, setUserLocation]   = useState(null);
  const [pendingBookings, setPending]     = useState([]);
  const [incomingBooking, setIncoming]    = useState(null);
  const [todayStats, setTodayStats]       = useState({ trips: 0, earnings: 0 });
  const [showModal, setShowModal]         = useState(false);

  const pulseAnim = useRef(new Animated.Value(1)).current;
  const pollRef   = useRef(null);
  const mapRef    = useRef(null);

  // Pulse animation for online indicator
  useEffect(() => {
    if (online) {
      Animated.loop(
        Animated.sequence([
          Animated.timing(pulseAnim, { toValue: 1.4, duration: 900, useNativeDriver: true }),
          Animated.timing(pulseAnim, { toValue: 1, duration: 900, useNativeDriver: true }),
        ])
      ).start();
    } else {
      pulseAnim.stopAnimation();
      pulseAnim.setValue(1);
    }
  }, [online]);

  // Location
  useEffect(() => {
    (async () => {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted') return;
      const loc = await Location.getCurrentPositionAsync({});
      const { latitude, longitude } = loc.coords;
      setUserLocation({ latitude, longitude });
      mapRef.current?.animateToRegion({ latitude, longitude, latitudeDelta: 0.04, longitudeDelta: 0.04 }, 800);
    })();
  }, []);

  // Polling for new bookings when online
  useEffect(() => {
    if (online && driver) {
      startPolling();
    } else {
      stopPolling();
      setIncoming(null);
      setShowModal(false);
    }
    return () => stopPolling();
  }, [online]);

  const startPolling = () => {
    poll();
    pollRef.current = setInterval(poll, POLL_INTERVAL);
  };

  const stopPolling = () => {
    if (pollRef.current) { clearInterval(pollRef.current); pollRef.current = null; }
  };

  const poll = useCallback(async () => {
    if (!driver) return;
    try {
      const data = await fetchBookings(driver.driver_id, driver.token);
      if (data.success) {
        setTodayStats(data.today || { trips: 0, earnings: 0 });

        // If driver has an active booking, navigate there
        if (data.active_booking) {
          stopPolling();
          navigation.navigate('ActiveRide', { driver, booking: data.active_booking });
          return;
        }

        // Show latest new pending booking as incoming alert (only if not already showing)
        if (data.pending?.length > 0 && !showModal) {
          setIncoming(data.pending[0]);
          setShowModal(true);
        } else if (data.pending?.length === 0) {
          setShowModal(false);
          setIncoming(null);
        }
        setPending(data.pending || []);
      }
    } catch (e) {
      // Silently ignore polling errors
    }
  }, [driver, showModal]);

  const handleLogout = () => {
    Alert.alert('Sign Out', 'Are you sure you want to sign out?', [
      { text: 'Cancel', style: 'cancel' },
      { text: 'Sign Out', style: 'destructive', onPress: async () => {
        stopPolling();
        await clearSession();
        navigation.reset({ index: 0, routes: [{ name: 'Login' }] });
      }},
    ]);
  };

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />

      {/* Map */}
      <MapView
        ref={mapRef}
        style={StyleSheet.absoluteFillObject}
        provider={PROVIDER_GOOGLE}
        initialRegion={DEFAULT_COORDS}
        showsUserLocation
        showsMyLocationButton={false}
        customMapStyle={darkMapStyle}
        pitchEnabled={false}
      />

      {/* Offline overlay */}
      {!online && (
        <View style={styles.offlineOverlay}>
          <View style={styles.offlinePill}>
            <Ionicons name="cloud-offline-outline" size={20} color={COLORS.textMuted} />
            <Text style={styles.offlineText}>You are offline</Text>
          </View>
        </View>
      )}

      {/* Header */}
      <View style={styles.header}>
        <View>
          <Text style={styles.greeting}>Hi, {driver?.name?.split(' ')[0] || 'Driver'}</Text>
          <Text style={styles.vehicleSub}>{driver?.vehicle_plate || ''} · {driver?.vehicle_type || ''}</Text>
        </View>
        <View style={styles.headerRight}>
          <TouchableOpacity style={styles.headerBtn} onPress={() => navigation.navigate('Earnings', { driver })}>
            <Ionicons name="wallet-outline" size={20} color={COLORS.textPrimary} />
          </TouchableOpacity>
          <TouchableOpacity style={styles.headerBtn} onPress={handleLogout}>
            <Ionicons name="log-out-outline" size={20} color={COLORS.textMuted} />
          </TouchableOpacity>
        </View>
      </View>

      {/* Bottom Panel */}
      <View style={styles.panel}>
        {/* Today stats */}
        <View style={styles.statsRow}>
          <View style={styles.statCard}>
            <Text style={styles.statValue}>{todayStats.trips}</Text>
            <Text style={styles.statLabel}>Trips Today</Text>
          </View>
          <View style={styles.statDivider} />
          <View style={styles.statCard}>
            <Text style={styles.statValue}>KES {Math.round(todayStats.earnings).toLocaleString()}</Text>
            <Text style={styles.statLabel}>Today's Earnings</Text>
          </View>
        </View>

        {/* Online/Offline Toggle */}
        <TouchableOpacity
          style={[styles.toggleBtn, online ? styles.toggleBtnOnline : styles.toggleBtnOffline]}
          onPress={() => setOnline(!online)}
          activeOpacity={0.85}
        >
          {online ? (
            <View style={styles.toggleInner}>
              <Animated.View style={[styles.pulseDot, { transform: [{ scale: pulseAnim }] }]} />
              <View style={styles.solidDot} />
              <Text style={styles.toggleText}>YOU ARE ONLINE</Text>
              <Text style={styles.toggleSub}>Tap to go offline</Text>
            </View>
          ) : (
            <View style={styles.toggleInner}>
              <Ionicons name="power" size={28} color={COLORS.textMuted} />
              <Text style={[styles.toggleText, { color: COLORS.textMuted }]}>GO ONLINE</Text>
              <Text style={styles.toggleSub}>Tap to start receiving rides</Text>
            </View>
          )}
        </TouchableOpacity>

        {/* Nav */}
        <View style={styles.tabRow}>
          <TouchableOpacity style={styles.tabBtn} onPress={() => navigation.navigate('Earnings', { driver })}>
            <Ionicons name="bar-chart-outline" size={20} color={COLORS.textMuted} />
            <Text style={styles.tabLabel}>Earnings</Text>
          </TouchableOpacity>
          <TouchableOpacity style={styles.tabBtn} onPress={() => navigation.navigate('Profile', { driver })}>
            <Ionicons name="person-circle-outline" size={20} color={COLORS.textMuted} />
            <Text style={styles.tabLabel}>Profile</Text>
          </TouchableOpacity>
        </View>
      </View>

      {/* Incoming Booking Modal */}
      <IncomingBookingModal
        visible={showModal}
        booking={incomingBooking}
        driver={driver}
        onAccepted={(booking) => {
          setShowModal(false);
          stopPolling();
          navigation.navigate('ActiveRide', { driver, booking });
        }}
        onDeclined={() => {
          setShowModal(false);
          setIncoming(null);
        }}
      />
    </View>
  );
}

const darkMapStyle = [
  { elementType: 'geometry', stylers: [{ color: '#1a1f2e' }] },
  { elementType: 'labels.text.fill', stylers: [{ color: '#8ec3b9' }] },
  { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#252d3d' }] },
  { featureType: 'road.highway', elementType: 'geometry', stylers: [{ color: '#27AE60' }, { lightness: -60 }] },
  { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#0e1626' }] },
  { featureType: 'poi', stylers: [{ visibility: 'off' }] },
];

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },

  header: {
    position: 'absolute', top: 0, left: 0, right: 0,
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingTop: 52, paddingBottom: 12, paddingHorizontal: SIZES.padding,
    backgroundColor: COLORS.overlayLight, zIndex: 10,
    borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  greeting:   { fontSize: SIZES.lg, fontWeight: '700', color: COLORS.textPrimary },
  vehicleSub: { fontSize: SIZES.sm, color: COLORS.primary, marginTop: 2, textTransform: 'uppercase', fontWeight: '600' },
  headerRight:{ flexDirection: 'row', gap: 8 },
  headerBtn:  { width: 38, height: 38, borderRadius: 12, backgroundColor: COLORS.surfaceElevated, alignItems: 'center', justifyContent: 'center', borderWidth: 1, borderColor: COLORS.border },

  offlineOverlay: { position: 'absolute', top: '40%', left: 0, right: 0, alignItems: 'center', zIndex: 5 },
  offlinePill: {
    flexDirection: 'row', alignItems: 'center', gap: 8,
    backgroundColor: COLORS.overlayLight, borderRadius: 30, paddingHorizontal: 20, paddingVertical: 10,
    borderWidth: 1, borderColor: COLORS.border,
  },
  offlineText: { color: COLORS.textMuted, fontWeight: '600', fontSize: SIZES.md },

  panel: {
    position: 'absolute', bottom: 0, left: 0, right: 0,
    backgroundColor: COLORS.surface, borderTopLeftRadius: 24, borderTopRightRadius: 24,
    paddingHorizontal: SIZES.padding, paddingTop: 20, paddingBottom: 36, ...SHADOWS.large,
    borderTopWidth: 1, borderTopColor: COLORS.border,
  },

  statsRow: { flexDirection: 'row', marginBottom: 20 },
  statCard: { flex: 1, alignItems: 'center' },
  statDivider: { width: 1, backgroundColor: COLORS.border, marginHorizontal: 12 },
  statValue: { fontSize: SIZES.xl, fontWeight: '800', color: COLORS.textPrimary },
  statLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 4 },

  toggleBtn: {
    borderRadius: 20, paddingVertical: 20, alignItems: 'center',
    marginBottom: 20, borderWidth: 2,
  },
  toggleBtnOnline:  { backgroundColor: COLORS.primaryLight, borderColor: COLORS.primary },
  toggleBtnOffline: { backgroundColor: COLORS.surfaceElevated, borderColor: COLORS.border },
  toggleInner: { alignItems: 'center', gap: 4 },
  pulseDot: {
    position: 'absolute', top: -8,
    width: 16, height: 16, borderRadius: 8, backgroundColor: 'rgba(39,174,96,0.3)',
  },
  solidDot: { width: 12, height: 12, borderRadius: 6, backgroundColor: COLORS.primary, marginBottom: 8 },
  toggleText: { fontSize: SIZES.base, fontWeight: '800', color: COLORS.primary, letterSpacing: 1 },
  toggleSub:  { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },

  tabRow: { flexDirection: 'row', justifyContent: 'space-around' },
  tabBtn: { alignItems: 'center', gap: 4, paddingVertical: 6, flex: 1 },
  tabLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, fontWeight: '500' },
});
