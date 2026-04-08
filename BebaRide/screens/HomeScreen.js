import React, { useState, useEffect, useRef } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity,
  ActivityIndicator, StatusBar, Animated, Image,
} from 'react-native';
import MapView, { Marker, PROVIDER_GOOGLE } from 'react-native-maps';
import * as Location from 'expo-location';
import { Ionicons, MaterialIcons, Feather } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS, DEFAULT_COORDS } from '../constants/theme';
import { reverseGeocode } from '../services/api';

const QUICK_DESTINATIONS = [
  { name: 'JKIA', sub: 'Airport', lat: -1.3192, lng: 36.9275, icon: 'airplane', lib: 'Ionicons' },
  { name: 'CBD', sub: 'City Centre', lat: -1.2864, lng: 36.8172, icon: 'business', lib: 'Ionicons' },
  { name: 'Westlands', sub: 'Westlands', lat: -1.2673, lng: 36.8065, icon: 'storefront-outline', lib: 'Ionicons' },
  { name: 'Karen', sub: 'Karen', lat: -1.3270, lng: 36.7076, icon: 'leaf-outline', lib: 'Ionicons' },
];

export default function HomeScreen({ navigation, route }) {
  const passenger = route.params?.passenger || null;
  const mapRef = useRef(null);
  const [region, setRegion] = useState(DEFAULT_COORDS);
  const [userLocation, setUserLocation] = useState(null);
  const [locationName, setLocationName] = useState('');
  const [loadingLocation, setLoadingLocation] = useState(true);
  const cardAnim = useRef(new Animated.Value(100)).current;

  useEffect(() => {
    Animated.spring(cardAnim, {
      toValue: 0,
      useNativeDriver: true,
      tension: 60,
      friction: 9,
    }).start();
    fetchUserLocation();
  }, []);

  const fetchUserLocation = async () => {
    try {
      const { status } = await Location.requestForegroundPermissionsAsync();
      if (status !== 'granted') { setLoadingLocation(false); return; }
      const loc = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
      const { latitude, longitude } = loc.coords;
      setUserLocation({ latitude, longitude });
      const newRegion = { latitude, longitude, latitudeDelta: 0.03, longitudeDelta: 0.03 };
      setRegion(newRegion);
      mapRef.current?.animateToRegion(newRegion, 800);
      const name = await reverseGeocode(latitude, longitude);
      setLocationName(name);
    } catch (e) {
      console.log('Location error:', e);
    } finally {
      setLoadingLocation(false);
    }
  };

  const handleWhereTo = () => {
    navigation.navigate('LocationSearch', {
      pickupLat: userLocation?.latitude || DEFAULT_COORDS.latitude,
      pickupLng: userLocation?.longitude || DEFAULT_COORDS.longitude,
      pickupName: locationName || 'Current Location',
    });
  };

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" backgroundColor="transparent" translucent />

      <MapView
        ref={mapRef}
        style={StyleSheet.absoluteFillObject}
        provider={PROVIDER_GOOGLE}
        initialRegion={region}
        showsUserLocation
        showsMyLocationButton={false}
        customMapStyle={darkMapStyle}
      >
        {userLocation && (
          <Marker coordinate={userLocation} anchor={{ x: 0.5, y: 0.5 }}>
            <View style={styles.userMarker}>
              <View style={styles.userMarkerInner} />
            </View>
          </Marker>
        )}
      </MapView>

      {/* Header */}
      <View style={styles.header}>
        <Image source={require('../assets/logo.png')} style={styles.logo} resizeMode="contain" />
        <TouchableOpacity
          style={styles.menuBtn}
          onPress={() => navigation.navigate('RideHistory', { passenger })}
        >
          <Ionicons name="person-circle-outline" size={22} color={COLORS.textPrimary} />
        </TouchableOpacity>
      </View>

      {/* Bottom Card */}
      <Animated.View style={[styles.bottomCard, { transform: [{ translateY: cardAnim }] }]}>
        <Text style={styles.greeting}>
          {passenger?.name ? `Hi, ${passenger.name.split(' ')[0]}!` : `Good ${getTimeOfDay()}`}
        </Text>
        <Text style={styles.subGreeting}>Where are you going?</Text>

        <TouchableOpacity style={styles.whereToBtn} onPress={handleWhereTo} activeOpacity={0.85}>
          <View style={styles.whereToIcon}>
            <Ionicons name="radio-button-on" size={14} color={COLORS.primary} />
          </View>
          <View style={styles.whereToContent}>
            {loadingLocation ? (
              <ActivityIndicator size="small" color={COLORS.primary} />
            ) : (
              <Text style={styles.whereToText}>Where to?</Text>
            )}
            <Text style={styles.currentLoc} numberOfLines={1}>
              {locationName || 'Tap to enter pickup location'}
            </Text>
          </View>
          <View style={styles.arrowCircle}>
            <Ionicons name="arrow-forward" size={16} color="#fff" />
          </View>
        </TouchableOpacity>

        <Text style={styles.quickTitle}>Popular in Nairobi</Text>
        <View style={styles.quickRow}>
          {QUICK_DESTINATIONS.map((dest) => (
            <TouchableOpacity
              key={dest.name}
              style={styles.quickChip}
              onPress={() =>
                navigation.navigate('LocationSearch', {
                  pickupLat: userLocation?.latitude || DEFAULT_COORDS.latitude,
                  pickupLng: userLocation?.longitude || DEFAULT_COORDS.longitude,
                  pickupName: locationName || 'Current Location',
                  prefilledDropoff: dest,
                })
              }
            >
              <Ionicons name={dest.icon} size={18} color={COLORS.primary} />
              <Text style={styles.quickName}>{dest.name}</Text>
            </TouchableOpacity>
          ))}
        </View>
      </Animated.View>
    </View>
  );
}

function getTimeOfDay() {
  const h = new Date().getHours();
  if (h < 12) return 'morning';
  if (h < 17) return 'afternoon';
  return 'evening';
}

const darkMapStyle = [
  { elementType: 'geometry', stylers: [{ color: '#1a1f2e' }] },
  { elementType: 'labels.text.fill', stylers: [{ color: '#8ec3b9' }] },
  { elementType: 'labels.text.stroke', stylers: [{ color: '#1a3646' }] },
  { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#252d3d' }] },
  { featureType: 'road.highway', elementType: 'geometry', stylers: [{ color: '#1570EF' }, { lightness: -60 }] },
  { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#0e1626' }] },
  { featureType: 'poi', stylers: [{ visibility: 'off' }] },
];

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  header: {
    position: 'absolute', top: 0, left: 0, right: 0,
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    paddingHorizontal: SIZES.padding, paddingTop: 52, paddingBottom: 12, zIndex: 10,
  },
  logo: { width: 110, height: 36 },
  menuBtn: {
    padding: 10, backgroundColor: COLORS.overlayLight,
    borderRadius: 10, borderWidth: 1, borderColor: COLORS.border,
  },
  userMarker: {
    width: 24, height: 24, borderRadius: 12,
    backgroundColor: 'rgba(21,112,239,0.25)', alignItems: 'center', justifyContent: 'center',
  },
  userMarkerInner: {
    width: 12, height: 12, borderRadius: 6,
    backgroundColor: COLORS.primary, borderWidth: 2, borderColor: '#fff',
  },
  bottomCard: {
    position: 'absolute', bottom: 0, left: 0, right: 0,
    backgroundColor: COLORS.surface,
    borderTopLeftRadius: 24, borderTopRightRadius: 24,
    paddingHorizontal: SIZES.padding, paddingTop: 20, paddingBottom: 36,
    ...SHADOWS.large,
  },
  greeting: { fontSize: SIZES.sm, color: COLORS.textMuted, marginBottom: 2 },
  subGreeting: { fontSize: SIZES.xl, fontWeight: '700', color: COLORS.textPrimary, marginBottom: 16 },
  whereToBtn: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: COLORS.surfaceElevated,
    borderRadius: SIZES.radius, paddingVertical: 14, paddingHorizontal: 14,
    marginBottom: 20, borderWidth: 1, borderColor: COLORS.border, ...SHADOWS.small,
  },
  whereToIcon: {
    width: 32, height: 32, borderRadius: 16,
    backgroundColor: COLORS.primaryLight, alignItems: 'center', justifyContent: 'center', marginRight: 12,
  },
  whereToContent: { flex: 1 },
  whereToText: { fontSize: SIZES.base, fontWeight: '600', color: COLORS.textPrimary },
  currentLoc: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },
  arrowCircle: {
    width: 32, height: 32, borderRadius: 16,
    backgroundColor: COLORS.primary, alignItems: 'center', justifyContent: 'center',
  },
  quickTitle: {
    fontSize: SIZES.sm, color: COLORS.textMuted, marginBottom: 10,
    fontWeight: '600', textTransform: 'uppercase', letterSpacing: 0.8,
  },
  quickRow: { flexDirection: 'row', gap: 10 },
  quickChip: {
    flex: 1, alignItems: 'center', backgroundColor: COLORS.surfaceElevated,
    borderRadius: SIZES.radius, paddingVertical: 12, gap: 6,
    borderWidth: 1, borderColor: COLORS.border,
  },
  quickName: { fontSize: SIZES.sm, color: COLORS.textSecondary, fontWeight: '500' },
});
