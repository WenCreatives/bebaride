import React, { useState, useEffect, useRef } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity, FlatList,
  ActivityIndicator, StatusBar, Animated, Image,
} from 'react-native';
import MapView, { Marker, Polyline, PROVIDER_GOOGLE } from 'react-native-maps';
import { Ionicons, MaterialCommunityIcons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { getPricing, calculateFare } from '../services/api';

// Map category names to local fleet images
const VEHICLE_IMAGES = {
  economy: require('../assets/fleet/economy.png'),
  compact: require('../assets/fleet/compact.png'),
  standard: require('../assets/fleet/standard.png'),
  luxury: require('../assets/fleet/luxury.png'),
  suv: require('../assets/fleet/suv.png'),
  van: require('../assets/fleet/van-fullsize.png'),
  minibus: require('../assets/fleet/minibus.png'),
  landcruiser: require('../assets/fleet/landcruiser-safari.png'),
};

const VEHICLE_FALLBACK = [
  { category_name: 'economy', display_name: 'Economy', base_fare: 100, price_per_km: 45, passengers: 3, luggage: 2 },
  { category_name: 'compact', display_name: 'Compact', base_fare: 150, price_per_km: 60, passengers: 4, luggage: 3 },
  { category_name: 'standard', display_name: 'Standard', base_fare: 180, price_per_km: 70, passengers: 4, luggage: 4 },
  { category_name: 'luxury', display_name: 'Luxury', base_fare: 400, price_per_km: 120, passengers: 4, luggage: 4 },
  { category_name: 'suv', display_name: 'SUV', base_fare: 250, price_per_km: 90, passengers: 6, luggage: 5 },
];

export default function RideSelectionScreen({ route, navigation }) {
  const {
    pickupName, dropoffName,
    pickupLat, pickupLng, dropoffLat, dropoffLng,
    distanceKm, durationMinutes, routeCoords,
  } = route.params;

  const mapRef = useRef(null);
  const slideAnim = useRef(new Animated.Value(300)).current;
  const [vehicles, setVehicles] = useState([]);
  const [finalMultiplier, setFinalMultiplier] = useState(1.0);
  const [surgeInfo, setSurgeInfo] = useState(null);
  const [loading, setLoading] = useState(true);
  const [selected, setSelected] = useState(null);

  useEffect(() => {
    loadPricing();
    setTimeout(() => {
      mapRef.current?.fitToCoordinates(
        [{ latitude: pickupLat, longitude: pickupLng }, { latitude: dropoffLat, longitude: dropoffLng }],
        { edgePadding: { top: 100, right: 60, bottom: 360, left: 60 }, animated: true }
      );
    }, 600);
    Animated.spring(slideAnim, { toValue: 0, useNativeDriver: true, tension: 55, friction: 9 }).start();
  }, []);

  const loadPricing = async () => {
    try {
      const data = await getPricing();
      const multiplier = data.final_multiplier || 1.0;
      setFinalMultiplier(multiplier);
      if (data.surge?.active) setSurgeInfo(data.surge);
      const cats = data.categories?.length > 0 ? data.categories : VEHICLE_FALLBACK;
      setVehicles(cats);
      setSelected(cats[0]);
    } catch (e) {
      setVehicles(VEHICLE_FALLBACK);
      setSelected(VEHICLE_FALLBACK[0]);
    } finally {
      setLoading(false);
    }
  };

  const handleBook = () => {
    if (!selected) return;
    const fare = calculateFare(selected, distanceKm, durationMinutes, finalMultiplier);
    navigation.navigate('Booking', {
      pickupName, dropoffName,
      pickupLat, pickupLng, dropoffLat, dropoffLng,
      distanceKm, durationMinutes,
      selectedVehicle: selected,
      baseFare: parseFloat(selected.base_fare || 100),
      pricePerKm: parseFloat(selected.price_per_km || 50),
      totalAmount: fare,
    });
  };

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />

      <MapView
        ref={mapRef}
        style={StyleSheet.absoluteFillObject}
        provider={PROVIDER_GOOGLE}
        customMapStyle={darkMapStyle}
        initialRegion={{
          latitude: (pickupLat + dropoffLat) / 2,
          longitude: (pickupLng + dropoffLng) / 2,
          latitudeDelta: Math.abs(pickupLat - dropoffLat) * 2.5 + 0.02,
          longitudeDelta: Math.abs(pickupLng - dropoffLng) * 2.5 + 0.02,
        }}
      >
        {routeCoords?.length > 0 && (
          <Polyline coordinates={routeCoords} strokeColor={COLORS.primary} strokeWidth={5} />
        )}
        <Marker coordinate={{ latitude: pickupLat, longitude: pickupLng }}>
          <View style={styles.pickupMarker}><View style={styles.pickupDot} /></View>
        </Marker>
        <Marker coordinate={{ latitude: dropoffLat, longitude: dropoffLng }}>
          <View style={styles.dropoffMarker}><View style={styles.dropoffDot} /></View>
        </Marker>
      </MapView>

      {/* Back */}
      <TouchableOpacity style={styles.backBtn} onPress={() => navigation.goBack()}>
        <Ionicons name="arrow-back" size={20} color={COLORS.textPrimary} />
      </TouchableOpacity>

      {/* Route Pill */}
      <View style={styles.routePill}>
        <Ionicons name="navigate" size={12} color={COLORS.primary} style={{ marginRight: 6 }} />
        <Text style={styles.routeText} numberOfLines={1}>
          {pickupName.split(',')[0]} → {dropoffName.split(',')[0]}
        </Text>
        <Text style={styles.routeMeta}>  ·  {distanceKm.toFixed(1)} km · {Math.round(durationMinutes)} min</Text>
      </View>

      {/* Bottom Panel */}
      <Animated.View style={[styles.panel, { transform: [{ translateY: slideAnim }] }]}>
        {surgeInfo && (
          <View style={styles.surgeBanner}>
            <Ionicons name="flash" size={14} color={COLORS.warning} style={{ marginRight: 6 }} />
            <Text style={styles.surgeText}>
              Surge pricing active · {Math.round((finalMultiplier - 1) * 100)}% increase
            </Text>
          </View>
        )}

        <Text style={styles.panelTitle}>Choose a ride</Text>

        {loading ? (
          <ActivityIndicator color={COLORS.primary} style={{ marginVertical: 20 }} />
        ) : (
          <FlatList
            data={vehicles}
            keyExtractor={(item) => item.category_name}
            showsVerticalScrollIndicator={false}
            style={{ maxHeight: 280 }}
            renderItem={({ item }) => {
              const fare = calculateFare(item, distanceKm, durationMinutes, finalMultiplier);
              const isSelected = selected?.category_name === item.category_name;
              const vehicleImage = VEHICLE_IMAGES[item.category_name];
              return (
                <TouchableOpacity
                  style={[styles.vehicleCard, isSelected && styles.vehicleCardSelected]}
                  onPress={() => setSelected(item)}
                  activeOpacity={0.8}
                >
                  {/* Vehicle Image */}
                  <View style={styles.vehicleImageContainer}>
                    {vehicleImage ? (
                      <Image
                        source={vehicleImage}
                        style={styles.vehicleImage}
                        resizeMode="contain"
                      />
                    ) : (
                      <MaterialCommunityIcons name="car-side" size={40} color={COLORS.textSecondary} />
                    )}
                  </View>

                  {/* Vehicle Info */}
                  <View style={styles.vehicleInfo}>
                    <Text style={styles.vehicleName}>{item.display_name}</Text>
                    <View style={styles.vehicleMetaRow}>
                      <Ionicons name="people-outline" size={12} color={COLORS.textMuted} />
                      <Text style={styles.vehicleMetaText}>{item.passengers || item.max_passengers || 4}</Text>
                      <Ionicons name="briefcase-outline" size={12} color={COLORS.textMuted} style={{ marginLeft: 8 }} />
                      <Text style={styles.vehicleMetaText}>{item.luggage || 3}</Text>
                    </View>
                  </View>

                  {/* Price */}
                  <View style={styles.vehiclePriceCol}>
                    <Text style={styles.vehicleFare}>KES {fare.toLocaleString()}</Text>
                    {finalMultiplier > 1 && (
                      <Text style={styles.vehicleSurge}>{finalMultiplier.toFixed(1)}× surge</Text>
                    )}
                  </View>

                  {isSelected && (
                    <View style={styles.selectedCheck}>
                      <Ionicons name="checkmark-circle" size={18} color={COLORS.primary} />
                    </View>
                  )}
                </TouchableOpacity>
              );
            }}
          />
        )}

        <TouchableOpacity
          style={[styles.bookBtn, !selected && styles.bookBtnDisabled]}
          onPress={handleBook}
          disabled={!selected}
        >
          <Text style={styles.bookBtnText}>
            BOOK {selected?.display_name?.toUpperCase() || 'RIDE'}
          </Text>
          {selected && (
            <Text style={styles.bookBtnFare}>
              · KES {calculateFare(selected, distanceKm, durationMinutes, finalMultiplier).toLocaleString()}
            </Text>
          )}
        </TouchableOpacity>
      </Animated.View>
    </View>
  );
}

const darkMapStyle = [
  { elementType: 'geometry', stylers: [{ color: '#1a1f2e' }] },
  { elementType: 'labels.text.fill', stylers: [{ color: '#8ec3b9' }] },
  { featureType: 'road', elementType: 'geometry', stylers: [{ color: '#252d3d' }] },
  { featureType: 'road.highway', elementType: 'geometry', stylers: [{ color: '#1570EF' }, { lightness: -60 }] },
  { featureType: 'water', elementType: 'geometry', stylers: [{ color: '#0e1626' }] },
  { featureType: 'poi', stylers: [{ visibility: 'off' }] },
];

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  backBtn: {
    position: 'absolute', top: 54, left: SIZES.padding,
    width: 40, height: 40, borderRadius: 20,
    backgroundColor: COLORS.overlayLight, alignItems: 'center', justifyContent: 'center', zIndex: 10,
    borderWidth: 1, borderColor: COLORS.border,
  },
  routePill: {
    position: 'absolute', top: 54, left: 74, right: SIZES.padding,
    backgroundColor: COLORS.overlayLight, borderRadius: SIZES.radius,
    paddingHorizontal: 14, paddingVertical: 10, zIndex: 10,
    flexDirection: 'row', alignItems: 'center',
    borderWidth: 1, borderColor: COLORS.border,
  },
  routeText: { fontSize: SIZES.sm, fontWeight: '700', color: COLORS.textPrimary, flex: 1 },
  routeMeta: { fontSize: SIZES.xs, color: COLORS.textMuted },

  pickupMarker: { width: 20, height: 20, borderRadius: 10, backgroundColor: 'rgba(39,174,96,0.25)', alignItems: 'center', justifyContent: 'center' },
  pickupDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.success },
  dropoffMarker: { width: 20, height: 20, borderRadius: 10, backgroundColor: 'rgba(231,76,60,0.25)', alignItems: 'center', justifyContent: 'center' },
  dropoffDot: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.danger },

  panel: {
    position: 'absolute', bottom: 0, left: 0, right: 0,
    backgroundColor: COLORS.surface, borderTopLeftRadius: 24, borderTopRightRadius: 24,
    paddingHorizontal: SIZES.padding, paddingTop: 16, paddingBottom: 36, ...SHADOWS.large,
  },
  surgeBanner: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: 'rgba(243, 156, 18, 0.12)', borderRadius: SIZES.radius,
    padding: 10, marginBottom: 12, borderWidth: 1, borderColor: 'rgba(243,156,18,0.25)',
  },
  surgeText: { color: COLORS.warning, fontSize: SIZES.sm, fontWeight: '600' },
  panelTitle: { fontSize: SIZES.lg, fontWeight: '700', color: COLORS.textPrimary, marginBottom: 12 },

  vehicleCard: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: COLORS.surfaceElevated, borderRadius: SIZES.radius,
    paddingHorizontal: 12, paddingVertical: 10, marginBottom: 8,
    borderWidth: 1.5, borderColor: COLORS.border,
  },
  vehicleCardSelected: { borderColor: COLORS.primary, backgroundColor: 'rgba(21,112,239,0.07)' },
  vehicleImageContainer: { width: 72, height: 44, alignItems: 'center', justifyContent: 'center', marginRight: 10 },
  vehicleImage: { width: 72, height: 40 },
  vehicleInfo: { flex: 1 },
  vehicleName: { fontSize: SIZES.md, fontWeight: '700', color: COLORS.textPrimary },
  vehicleMetaRow: { flexDirection: 'row', alignItems: 'center', marginTop: 4 },
  vehicleMetaText: { fontSize: SIZES.xs, color: COLORS.textMuted, marginLeft: 3 },
  vehiclePriceCol: { alignItems: 'flex-end' },
  vehicleFare: { fontSize: SIZES.md, fontWeight: '700', color: COLORS.textPrimary },
  vehicleSurge: { fontSize: SIZES.xs, color: COLORS.warning, fontWeight: '600', marginTop: 2 },
  selectedCheck: { marginLeft: 8 },

  bookBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 16, alignItems: 'center', marginTop: 12,
    flexDirection: 'row', justifyContent: 'center', gap: 6, ...SHADOWS.medium,
  },
  bookBtnDisabled: { opacity: 0.4 },
  bookBtnText: { color: '#fff', fontWeight: '700', fontSize: SIZES.base, letterSpacing: 0.5 },
  bookBtnFare: { color: 'rgba(255,255,255,0.75)', fontWeight: '600', fontSize: SIZES.md },
});
