import React, { useState, useRef, useEffect } from 'react';
import {
  View, Text, StyleSheet, TextInput, TouchableOpacity,
  FlatList, ActivityIndicator, StatusBar, Keyboard,
} from 'react-native';
import { Ionicons, Feather } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { searchPlaces, getRoute } from '../services/api';

const POPULAR = [
  { name: 'JKIA Airport', sub: 'Jomo Kenyatta International', icon: 'airplane-outline', lat: -1.3192, lng: 36.9275 },
  { name: 'Nairobi CBD', sub: 'City Centre, Nairobi', icon: 'business-outline', lat: -1.2864, lng: 36.8172 },
  { name: 'Westlands', sub: 'Westlands, Nairobi', icon: 'storefront-outline', lat: -1.2673, lng: 36.8065 },
  { name: 'The Hub Karen', sub: 'Karen Shopping Centre', icon: 'cart-outline', lat: -1.3270, lng: 36.7076 },
  { name: 'Sarit Centre', sub: 'Westlands, Nairobi', icon: 'bag-handle-outline', lat: -1.2634, lng: 36.8002 },
];

export default function LocationSearchScreen({ route, navigation }) {
  const { pickupLat, pickupLng, pickupName, prefilledDropoff } = route.params || {};

  const [pickup, setPickup] = useState(pickupName || '');
  const [dropoff, setDropoff] = useState(prefilledDropoff?.name || '');
  const [activeField, setActiveField] = useState('dropoff');
  const [results, setResults] = useState([]);
  const [searching, setSearching] = useState(false);
  const [calculating, setCalculating] = useState(false);

  const dropoffRef = useRef(null);
  const searchTimer = useRef(null);
  const coords = useRef({
    pickupLat: pickupLat || -1.2921,
    pickupLng: pickupLng || 36.8219,
    dropoffLat: prefilledDropoff?.lat || null,
    dropoffLng: prefilledDropoff?.lng || null,
  });

  useEffect(() => {
    if (prefilledDropoff) {
      coords.current.dropoffLat = prefilledDropoff.lat;
      coords.current.dropoffLng = prefilledDropoff.lng;
    }
    setTimeout(() => dropoffRef.current?.focus(), 300);
  }, []);

  const handleSearch = (text, field) => {
    if (field === 'pickup') setPickup(text);
    else setDropoff(text);
    setActiveField(field);
    clearTimeout(searchTimer.current);
    if (text.trim().length < 2) { setResults([]); return; }
    searchTimer.current = setTimeout(async () => {
      setSearching(true);
      const places = await searchPlaces(text);
      setResults(places);
      setSearching(false);
    }, 400);
  };

  const selectPlace = (place) => {
    Keyboard.dismiss();
    const [lng, lat] = place.center;
    if (activeField === 'pickup') {
      setPickup(place.place_name);
      coords.current.pickupLat = lat;
      coords.current.pickupLng = lng;
    } else {
      setDropoff(place.place_name);
      coords.current.dropoffLat = lat;
      coords.current.dropoffLng = lng;
    }
    setResults([]);
  };

  const handleSeeRides = async () => {
    if (!pickup.trim() || !dropoff.trim() || !coords.current.dropoffLat) return;
    setCalculating(true);
    try {
      const routeData = await getRoute(
        coords.current.pickupLng, coords.current.pickupLat,
        coords.current.dropoffLng, coords.current.dropoffLat,
      );
      navigation.navigate('RideSelection', {
        pickupName: pickup, dropoffName: dropoff,
        pickupLat: coords.current.pickupLat, pickupLng: coords.current.pickupLng,
        dropoffLat: coords.current.dropoffLat, dropoffLng: coords.current.dropoffLng,
        distanceKm: routeData.distanceKm,
        durationMinutes: routeData.durationMinutes,
        routeCoords: routeData.coordinates,
      });
    } catch (e) {
      console.error('Route error:', e);
    } finally {
      setCalculating(false);
    }
  };

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />

      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={COLORS.textPrimary} />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Set your route</Text>
        <View style={{ width: 36 }} />
      </View>

      {/* Input Fields */}
      <View style={styles.inputCard}>
        {/* Connector line */}
        <View style={styles.connectorContainer}>
          <View style={styles.dotGreen} />
          <View style={styles.connectorLine} />
          <View style={styles.dotRed} />
        </View>

        <View style={styles.inputsWrapper}>
          <View style={styles.inputRow}>
            <TextInput
              style={styles.input}
              value={pickup}
              onChangeText={(t) => handleSearch(t, 'pickup')}
              onFocus={() => setActiveField('pickup')}
              placeholder="Pickup location"
              placeholderTextColor={COLORS.textMuted}
              returnKeyType="next"
            />
          </View>
          <View style={styles.divider} />
          <View style={styles.inputRow}>
            <TextInput
              ref={dropoffRef}
              style={styles.input}
              value={dropoff}
              onChangeText={(t) => handleSearch(t, 'dropoff')}
              onFocus={() => setActiveField('dropoff')}
              placeholder="Where to?"
              placeholderTextColor={COLORS.textMuted}
              returnKeyType="search"
            />
            {dropoff.length > 0 && (
              <TouchableOpacity onPress={() => { setDropoff(''); setResults([]); }} style={styles.clearBtn}>
                <Feather name="x" size={16} color={COLORS.textMuted} />
              </TouchableOpacity>
            )}
          </View>
        </View>

        {/* Swap button */}
        <TouchableOpacity
          style={styles.swapBtn}
          onPress={() => {
            const tmpName = pickup; setPickup(dropoff); setDropoff(tmpName);
            const tmpLat = coords.current.pickupLat; const tmpLng = coords.current.pickupLng;
            coords.current.pickupLat = coords.current.dropoffLat;
            coords.current.pickupLng = coords.current.dropoffLng;
            coords.current.dropoffLat = tmpLat; coords.current.dropoffLng = tmpLng;
          }}
        >
          <Feather name="repeat" size={14} color={COLORS.primary} />
        </TouchableOpacity>
      </View>

      {/* Results / Hints */}
      {searching ? (
        <ActivityIndicator color={COLORS.primary} style={{ marginTop: 20 }} />
      ) : results.length > 0 ? (
        <FlatList
          data={results}
          keyExtractor={(item) => item.id}
          style={styles.resultsList}
          keyboardShouldPersistTaps="handled"
          renderItem={({ item }) => (
            <TouchableOpacity style={styles.resultItem} onPress={() => selectPlace(item)}>
              <View style={styles.resultIcon}>
                <Ionicons name="location-outline" size={18} color={COLORS.textSecondary} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.resultPrimary} numberOfLines={1}>{item.text || item.place_name}</Text>
                <Text style={styles.resultSecondary} numberOfLines={1}>{item.place_name}</Text>
              </View>
            </TouchableOpacity>
          )}
        />
      ) : (
        <View style={styles.hintsSection}>
          <Text style={styles.hintsTitle}>Popular Destinations</Text>
          {POPULAR.map((p) => (
            <TouchableOpacity
              key={p.name}
              style={styles.hintItem}
              onPress={() => {
                setDropoff(p.name);
                coords.current.dropoffLat = p.lat;
                coords.current.dropoffLng = p.lng;
                setResults([]);
              }}
            >
              <View style={styles.hintIcon}>
                <Ionicons name={p.icon} size={18} color={COLORS.primary} />
              </View>
              <View>
                <Text style={styles.hintName}>{p.name}</Text>
                <Text style={styles.hintSub}>{p.sub}</Text>
              </View>
            </TouchableOpacity>
          ))}
        </View>
      )}

      {/* See Rides Button */}
      {pickup && dropoff ? (
        <View style={styles.footer}>
          <TouchableOpacity
            style={[styles.seeRidesBtn, calculating && styles.seeRidesBtnDisabled]}
            onPress={handleSeeRides}
            disabled={calculating}
          >
            {calculating ? (
              <ActivityIndicator color="#fff" />
            ) : (
              <>
                <Text style={styles.seeRidesText}>SEE AVAILABLE RIDES</Text>
                <Ionicons name="arrow-forward" size={18} color="#fff" />
              </>
            )}
          </TouchableOpacity>
        </View>
      ) : null}
    </View>
  );
}

const styles = StyleSheet.create({
  container: { flex: 1, backgroundColor: COLORS.background },
  header: {
    flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between',
    paddingTop: 54, paddingBottom: 12, paddingHorizontal: SIZES.padding,
    backgroundColor: COLORS.surface, borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  backBtn: { width: 36, height: 36, alignItems: 'center', justifyContent: 'center' },
  headerTitle: { fontSize: SIZES.base, fontWeight: '700', color: COLORS.textPrimary },

  inputCard: {
    flexDirection: 'row', alignItems: 'center',
    backgroundColor: COLORS.surface, marginHorizontal: SIZES.padding, marginTop: 16,
    borderRadius: 14, borderWidth: 1, borderColor: COLORS.border, ...SHADOWS.medium,
    paddingHorizontal: 14, paddingVertical: 8,
  },
  connectorContainer: { alignItems: 'center', marginRight: 12, paddingVertical: 8 },
  dotGreen: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.success },
  connectorLine: { width: 1.5, flex: 1, backgroundColor: COLORS.border, marginVertical: 4, minHeight: 20 },
  dotRed: { width: 10, height: 10, borderRadius: 5, backgroundColor: COLORS.danger },
  inputsWrapper: { flex: 1 },
  inputRow: { flexDirection: 'row', alignItems: 'center', paddingVertical: 2 },
  input: { flex: 1, fontSize: SIZES.md, color: COLORS.textPrimary, paddingVertical: 12 },
  clearBtn: { padding: 6 },
  divider: { height: 1, backgroundColor: COLORS.border },
  swapBtn: {
    width: 32, height: 32, borderRadius: 16,
    backgroundColor: COLORS.surfaceElevated, borderWidth: 1, borderColor: COLORS.border,
    alignItems: 'center', justifyContent: 'center', marginLeft: 10,
  },

  resultsList: { flex: 1, marginTop: 8, paddingHorizontal: SIZES.padding },
  resultItem: {
    flexDirection: 'row', alignItems: 'center',
    paddingVertical: 14, borderBottomWidth: 1, borderBottomColor: COLORS.border, gap: 12,
  },
  resultIcon: {
    width: 36, height: 36, borderRadius: 18,
    backgroundColor: COLORS.surfaceElevated, alignItems: 'center', justifyContent: 'center',
  },
  resultPrimary: { fontSize: SIZES.md, color: COLORS.textPrimary, fontWeight: '500' },
  resultSecondary: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },

  hintsSection: { flex: 1, paddingHorizontal: SIZES.padding, paddingTop: 20 },
  hintsTitle: {
    fontSize: SIZES.sm, color: COLORS.textMuted, fontWeight: '600',
    textTransform: 'uppercase', letterSpacing: 0.8, marginBottom: 12,
  },
  hintItem: {
    flexDirection: 'row', alignItems: 'center', gap: 14,
    paddingVertical: 14, borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  hintIcon: {
    width: 38, height: 38, borderRadius: 10,
    backgroundColor: COLORS.surfaceElevated, alignItems: 'center', justifyContent: 'center',
    borderWidth: 1, borderColor: COLORS.border,
  },
  hintName: { fontSize: SIZES.md, color: COLORS.textPrimary, fontWeight: '600' },
  hintSub: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },

  footer: {
    padding: SIZES.padding, paddingBottom: 36,
    borderTopWidth: 1, borderTopColor: COLORS.border, backgroundColor: COLORS.surface,
  },
  seeRidesBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 16, alignItems: 'center', flexDirection: 'row',
    justifyContent: 'center', gap: 10, ...SHADOWS.medium,
  },
  seeRidesBtnDisabled: { opacity: 0.7 },
  seeRidesText: { color: '#fff', fontWeight: '700', fontSize: SIZES.base, letterSpacing: 0.5 },
});
