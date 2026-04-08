import React, { useState, useRef, useEffect } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity,
  StatusBar, Alert, Linking,
} from 'react-native';
import MapView, { Marker, Polyline, PROVIDER_GOOGLE } from 'react-native-maps';
import * as Location from 'expo-location';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { updateBookingStatus } from '../services/api';

const STATUS_FLOW = [
  { key: 'accepted',        label: 'On the way to pickup', action: 'I\'ve Arrived',  next: 'driver_arrived',  icon: 'navigate',        color: COLORS.info },
  { key: 'driver_arriving', label: 'On the way to pickup', action: 'I\'ve Arrived',  next: 'driver_arrived',  icon: 'navigate',        color: COLORS.info },
  { key: 'driver_arrived',  label: 'Arrived at pickup',    action: 'Start Ride',     next: 'ride_started',    icon: 'location',        color: COLORS.warning },
  { key: 'ride_started',    label: 'Ride in progress',     action: 'Complete Ride',  next: 'completed',       icon: 'car-sport',       color: COLORS.primary },
  { key: 'completed',       label: 'Ride Completed!',      action: null,             next: null,              icon: 'checkmark-circle',color: COLORS.success },
];

export default function ActiveRideScreen({ route, navigation }) {
  const { driver, booking } = route.params;
  const [currentStatus, setCurrentStatus] = useState(booking.booking_status || 'accepted');
  const [userLocation, setUserLocation]   = useState(null);
  const [updating, setUpdating]           = useState(false);
  const [showEarnings, setShowEarnings]   = useState(false);
  const mapRef = useRef(null);

  const pickup  = { latitude: parseFloat(booking.pickup_lat), longitude: parseFloat(booking.pickup_lng) };
  const dropoff = { latitude: parseFloat(booking.dropoff_lat), longitude: parseFloat(booking.dropoff_lng) };

  const statusInfo = STATUS_FLOW.find((s) => s.key === currentStatus) || STATUS_FLOW[0];
  const isCompleted = currentStatus === 'completed';

  useEffect(() => {
    (async () => {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted') return;
      const loc = await Location.getCurrentPositionAsync({});
      const { latitude, longitude } = loc.coords;
      setUserLocation({ latitude, longitude });

      // Fit map to route on screen open
      setTimeout(() => {
        mapRef.current?.fitToCoordinates([pickup, dropoff], {
          edgePadding: { top: 130, right: 50, bottom: 280, left: 50 }, animated: true,
        });
      }, 600);
    })();
  }, []);

  const handleAction = async () => {
    if (!statusInfo.next || updating) return;
    setUpdating(true);
    try {
      const data = await updateBookingStatus(
        driver.driver_id, driver.token, booking.id, statusInfo.next,
        userLocation?.latitude, userLocation?.longitude,
      );
      if (data.success) {
        setCurrentStatus(statusInfo.next);
        if (statusInfo.next === 'completed') setShowEarnings(true);
      } else {
        Alert.alert('Error', data.error || 'Could not update status.');
      }
    } catch (e) {
      Alert.alert('Error', 'Connection failed. Please try again.');
    } finally {
      setUpdating(false);
    }
  };

  const handleCall = () => {
    const phone = booking.customer_phone?.replace(/\s/g, '');
    if (phone) Linking.openURL(`tel:${phone}`);
  };

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />

      {/* Map */}
      <MapView
        ref={mapRef}
        style={StyleSheet.absoluteFillObject}
        provider={PROVIDER_GOOGLE}
        customMapStyle={darkMapStyle}
        showsUserLocation
        initialRegion={{
          latitude: (pickup.latitude + dropoff.latitude) / 2,
          longitude: (pickup.longitude + dropoff.longitude) / 2,
          latitudeDelta: Math.abs(pickup.latitude - dropoff.latitude) * 3 + 0.03,
          longitudeDelta: Math.abs(pickup.longitude - dropoff.longitude) * 3 + 0.03,
        }}
      >
        <Marker coordinate={pickup}>
          <View style={styles.pickupMarkerWrap}><View style={styles.pickupDot} /></View>
        </Marker>
        <Marker coordinate={dropoff}>
          <View style={styles.dropoffMarkerWrap}><View style={styles.dropoffDot} /></View>
        </Marker>
      </MapView>

      {/* Status Bar at top */}
      <View style={[styles.statusBar, { borderBottomColor: statusInfo.color }]}>
        <View style={[styles.statusIcon, { backgroundColor: statusInfo.color + '20' }]}>
          <Ionicons name={statusInfo.icon} size={20} color={statusInfo.color} />
        </View>
        <View>
          <Text style={styles.statusLabel}>{statusInfo.label}</Text>
          <Text style={styles.bookingRef}>Booking #{booking.id}</Text>
        </View>
      </View>

      {/* Bottom Panel */}
      <View style={styles.panel}>
        {/* Customer info */}
        {!isCompleted && (
          <View style={styles.customerCard}>
            <View style={styles.customerLeft}>
              <Ionicons name="person-circle" size={40} color={COLORS.textMuted} />
              <View>
                <Text style={styles.customerName}>{booking.customer_name}</Text>
                <Text style={styles.customerSub}>{booking.customer_phone}</Text>
              </View>
            </View>
            <View style={{ flexDirection: 'row', gap: 8 }}>
              <TouchableOpacity
                style={[styles.callBtn, { backgroundColor: COLORS.surfaceElevated }]}
                onPress={() => navigation.navigate('Chat', { booking, driver })}
              >
                <Ionicons name="chatbubble-ellipses" size={20} color={COLORS.primary} />
              </TouchableOpacity>
              <TouchableOpacity style={styles.callBtn} onPress={handleCall}>
                <Ionicons name="call" size={20} color="#fff" />
              </TouchableOpacity>
            </View>
          </View>
        )}

        {/* Route Summary */}
        <View style={styles.routeSummary}>
          <Ionicons name="location-outline" size={14} color={COLORS.success} />
          <Text style={styles.routeText} numberOfLines={1}>{booking.pickup_location}</Text>
        </View>
        <View style={[styles.routeSummary, { marginBottom: 16 }]}>
          <Ionicons name="flag-outline" size={14} color={COLORS.danger} />
          <Text style={styles.routeText} numberOfLines={1}>{booking.dropoff_location}</Text>
        </View>

        {/* Fare */}
        {isCompleted ? (
          <View style={styles.completedBlock}>
            <Ionicons name="checkmark-circle" size={56} color={COLORS.success} style={{ marginBottom: 10 }} />
            <Text style={styles.completedTitle}>Ride Completed!</Text>
            <Text style={styles.completedFare}>KES {parseInt(booking.total_amount).toLocaleString()}</Text>
            <Text style={styles.completedSub}>Great job! Head home or wait for the next ride.</Text>
            <TouchableOpacity
              style={styles.doneBtn}
              onPress={() => navigation.reset({ index: 0, routes: [{ name: 'Home', params: { driver } }] })}
            >
              <Text style={styles.doneBtnText}>BACK TO DASHBOARD</Text>
            </TouchableOpacity>
          </View>
        ) : (
          <>
            <View style={styles.fareRow}>
              <Text style={styles.fareLabel}>Fare</Text>
              <Text style={styles.fareAmount}>KES {parseInt(booking.total_amount).toLocaleString()}</Text>
            </View>
            <TouchableOpacity
              style={[styles.actionBtn, { backgroundColor: statusInfo.color }, updating && { opacity: 0.7 }]}
              onPress={handleAction}
              disabled={updating || !statusInfo.next}
            >
              <Ionicons name={statusInfo.icon} size={20} color="#fff" />
              <Text style={styles.actionBtnText}>{updating ? 'UPDATING...' : statusInfo.action}</Text>
            </TouchableOpacity>
          </>
        )}
      </View>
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

  statusBar: {
    position: 'absolute', top: 0, left: 0, right: 0,
    flexDirection: 'row', alignItems: 'center', gap: 12,
    paddingTop: 54, paddingBottom: 14, paddingHorizontal: SIZES.padding,
    backgroundColor: COLORS.overlayLight, zIndex: 10,
    borderBottomWidth: 2,
  },
  statusIcon: { width: 36, height: 36, borderRadius: 10, alignItems: 'center', justifyContent: 'center' },
  statusLabel: { fontSize: SIZES.md, color: COLORS.textPrimary, fontWeight: '700' },
  bookingRef: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },

  pickupMarkerWrap: { width: 20, height: 20, borderRadius: 10, backgroundColor: 'rgba(39,174,96,0.25)', alignItems: 'center', justifyContent: 'center' },
  pickupDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.success },
  dropoffMarkerWrap: { width: 20, height: 20, borderRadius: 10, backgroundColor: 'rgba(231,76,60,0.25)', alignItems: 'center', justifyContent: 'center' },
  dropoffDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.danger },

  panel: {
    position: 'absolute', bottom: 0, left: 0, right: 0,
    backgroundColor: COLORS.surface, borderTopLeftRadius: 24, borderTopRightRadius: 24,
    paddingHorizontal: SIZES.padding, paddingTop: 20, paddingBottom: 36, ...SHADOWS.large,
  },
  customerCard: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    marginBottom: 16, backgroundColor: COLORS.surfaceElevated,
    borderRadius: SIZES.radius, padding: 12, borderWidth: 1, borderColor: COLORS.border,
  },
  customerLeft: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  customerName: { fontSize: SIZES.md, color: COLORS.textPrimary, fontWeight: '700' },
  customerSub: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },
  callBtn: {
    width: 42, height: 42, borderRadius: 21, backgroundColor: COLORS.primary,
    alignItems: 'center', justifyContent: 'center', ...SHADOWS.small,
  },

  routeSummary: { flexDirection: 'row', alignItems: 'center', gap: 8, marginBottom: 6 },
  routeText: { fontSize: SIZES.sm, color: COLORS.textSecondary, flex: 1 },

  fareRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center', marginBottom: 14 },
  fareLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, fontWeight: '600' },
  fareAmount: { fontSize: SIZES.xl, fontWeight: '800', color: COLORS.primary },

  actionBtn: {
    borderRadius: SIZES.radiusFull, paddingVertical: 16,
    flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 10, ...SHADOWS.medium,
  },
  actionBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base, letterSpacing: 0.5 },

  completedBlock: { alignItems: 'center', paddingVertical: 10 },
  completedTitle: { fontSize: SIZES.xxl, fontWeight: '800', color: COLORS.textPrimary, marginBottom: 6 },
  completedFare: { fontSize: SIZES.xxxl, fontWeight: '900', color: COLORS.primary, marginBottom: 8 },
  completedSub: { fontSize: SIZES.md, color: COLORS.textMuted, textAlign: 'center', marginBottom: 20, lineHeight: 22 },
  doneBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 14, paddingHorizontal: 40, ...SHADOWS.medium,
  },
  doneBtnText: { color: '#fff', fontWeight: '800', fontSize: SIZES.base, letterSpacing: 0.5 },
});
