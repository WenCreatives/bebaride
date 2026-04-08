import React, { useState, useEffect } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity,
  StatusBar, FlatList, ActivityIndicator, Alert,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { getRideHistory, clearPassengerSession } from '../services/api';

const STATUS_LABELS = {
  pending:        { label: 'Pending',        color: COLORS.warning },
  accepted:       { label: 'Driver Assigned', color: COLORS.info },
  driver_arriving:{ label: 'Driver En Route', color: COLORS.info },
  driver_arrived: { label: 'Driver Arrived',  color: COLORS.textSecondary },
  ride_started:   { label: 'In Progress',     color: COLORS.primary },
  completed:      { label: 'Completed',       color: COLORS.success },
  cancelled:      { label: 'Cancelled',       color: COLORS.danger },
};

export default function RideHistoryScreen({ route, navigation }) {
  const { passenger } = route.params;
  const [rides, setRides]     = useState([]);
  const [loading, setLoading] = useState(true);
  const [profile, setProfile] = useState(passenger);

  useEffect(() => { load(); }, []);

  const load = async () => {
    try {
      const session = route.params?.token || passenger?.token;
      // Get token from params or from passenger object
      const tok = passenger?.token;
      if (!tok) return;
      const data = await getRideHistory(tok);
      if (data.success) {
        setRides(data.rides);
        setProfile(data.passenger);
      }
    } catch (e) { /* ignore */ }
    finally { setLoading(false); }
  };

  const handleLogout = () => {
    Alert.alert('Sign Out', 'You will need to verify your phone number again to log back in.', [
      { text: 'Cancel', style: 'cancel' },
      {
        text: 'Sign Out', style: 'destructive',
        onPress: async () => {
          await clearPassengerSession();
          navigation.reset({ index: 0, routes: [{ name: 'PhoneAuth' }] });
        },
      },
    ]);
  };

  const totalSpent = rides
    .filter((r) => r.booking_status === 'completed')
    .reduce((sum, r) => sum + parseFloat(r.total_amount || 0), 0);

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />

      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={COLORS.textPrimary} />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>My Account</Text>
        <TouchableOpacity onPress={handleLogout} style={styles.logoutBtn}>
          <Ionicons name="log-out-outline" size={20} color={COLORS.danger} />
        </TouchableOpacity>
      </View>

      <FlatList
        data={rides}
        keyExtractor={(item) => String(item.id)}
        showsVerticalScrollIndicator={false}
        contentContainerStyle={{ paddingBottom: 40 }}
        ListHeaderComponent={() => (
          <>
            {/* Profile Card */}
            <View style={styles.profileCard}>
              <View style={styles.avatar}>
                <Ionicons name="person" size={36} color={COLORS.primary} />
              </View>
              <View style={styles.profileInfo}>
                <Text style={styles.profileName}>{profile?.name || 'Bebaride User'}</Text>
                <Text style={styles.profilePhone}>{profile?.phone}</Text>
                {profile?.email ? <Text style={styles.profileEmail}>{profile.email}</Text> : null}
              </View>
            </View>

            {/* Stats */}
            <View style={styles.statsRow}>
              <View style={styles.statCard}>
                <Text style={styles.statVal}>{rides.filter(r => r.booking_status === 'completed').length}</Text>
                <Text style={styles.statLabel}>Total Rides</Text>
              </View>
              <View style={styles.statCard}>
                <Text style={styles.statVal}>KES {Math.round(totalSpent).toLocaleString()}</Text>
                <Text style={styles.statLabel}>Total Spent</Text>
              </View>
            </View>

            <Text style={styles.sectionTitle}>Ride History</Text>

            {loading && <ActivityIndicator color={COLORS.primary} style={{ marginTop: 20 }} />}
          </>
        )}
        ListEmptyComponent={() =>
          !loading ? (
            <View style={styles.empty}>
              <Ionicons name="car-outline" size={52} color={COLORS.textMuted} />
              <Text style={styles.emptyTitle}>No rides yet</Text>
              <Text style={styles.emptySubtitle}>Your ride history will appear here.</Text>
              <TouchableOpacity
                style={styles.bookNowBtn}
                onPress={() => navigation.reset({ index: 0, routes: [{ name: 'Home' }] })}
              >
                <Text style={styles.bookNowText}>Book Your First Ride</Text>
              </TouchableOpacity>
            </View>
          ) : null
        }
        renderItem={({ item }) => {
          const status = STATUS_LABELS[item.booking_status] || { label: item.booking_status, color: COLORS.textMuted };
          return (
            <View style={styles.rideCard}>
              <View style={styles.rideTop}>
                <View style={styles.rideRoute}>
                  <View style={styles.routeRow}>
                    <View style={styles.dotGreen} />
                    <Text style={styles.rideLocation} numberOfLines={1}>{item.pickup_location}</Text>
                  </View>
                  <View style={[styles.routeLine]} />
                  <View style={styles.routeRow}>
                    <View style={styles.dotRed} />
                    <Text style={styles.rideLocation} numberOfLines={1}>{item.dropoff_location}</Text>
                  </View>
                </View>
                <View style={styles.rideFare}>
                  <Text style={styles.rideAmount}>KES {parseInt(item.total_amount).toLocaleString()}</Text>
                  <View style={[styles.statusPill, { backgroundColor: status.color + '18' }]}>
                    <Text style={[styles.statusText, { color: status.color }]}>{status.label}</Text>
                  </View>
                </View>
              </View>
              <View style={styles.rideMeta}>
                <Text style={styles.rideMetaText}>{item.booking_ref}</Text>
                <Text style={styles.rideMetaText}>
                  {parseFloat(item.distance_km || 0).toFixed(1)} km
                </Text>
                <Text style={styles.rideMetaText}>
                  {new Date(item.created_at).toLocaleDateString('en-KE', { day: 'numeric', month: 'short' })}
                </Text>
              </View>
            </View>
          );
        }}
      />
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
  logoutBtn: { width: 36, height: 36, alignItems: 'center', justifyContent: 'center' },

  profileCard: {
    flexDirection: 'row', alignItems: 'center', gap: 14,
    margin: SIZES.padding, backgroundColor: COLORS.surface,
    borderRadius: SIZES.radius, padding: 16,
    borderWidth: 1, borderColor: COLORS.border, ...SHADOWS.small,
  },
  avatar: {
    width: 64, height: 64, borderRadius: 32,
    backgroundColor: COLORS.primaryLight, alignItems: 'center', justifyContent: 'center',
  },
  profileInfo: { flex: 1 },
  profileName:  { fontSize: SIZES.lg, fontWeight: '800', color: COLORS.textPrimary },
  profilePhone: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 3 },
  profileEmail: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },

  statsRow: { flexDirection: 'row', gap: 12, paddingHorizontal: SIZES.padding, marginBottom: 20 },
  statCard: {
    flex: 1, backgroundColor: COLORS.surface, borderRadius: SIZES.radius,
    padding: 14, alignItems: 'center', borderWidth: 1, borderColor: COLORS.border,
  },
  statVal:   { fontSize: SIZES.xl, fontWeight: '800', color: COLORS.primary },
  statLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 4 },

  sectionTitle: {
    fontSize: SIZES.base, fontWeight: '700', color: COLORS.textPrimary,
    paddingHorizontal: SIZES.padding, marginBottom: 10,
  },

  rideCard: {
    backgroundColor: COLORS.surface, marginHorizontal: SIZES.padding, marginBottom: 10,
    borderRadius: SIZES.radius, padding: 14, borderWidth: 1, borderColor: COLORS.border,
  },
  rideTop: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 10 },
  rideRoute: { flex: 1, gap: 4 },
  routeRow: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  dotGreen: { width: 8, height: 8, borderRadius: 4, backgroundColor: COLORS.success },
  dotRed:   { width: 8, height: 8, borderRadius: 4, backgroundColor: COLORS.danger },
  routeLine: { height: 10, width: 1.5, backgroundColor: COLORS.border, marginLeft: 3.5 },
  rideLocation: { fontSize: SIZES.sm, color: COLORS.textPrimary, fontWeight: '500', flex: 1 },
  rideFare: { alignItems: 'flex-end', gap: 6 },
  rideAmount: { fontSize: SIZES.md, fontWeight: '800', color: COLORS.primary },
  statusPill: { borderRadius: 6, paddingHorizontal: 8, paddingVertical: 3 },
  statusText: { fontSize: SIZES.xs, fontWeight: '700' },
  rideMeta: { flexDirection: 'row', justifyContent: 'space-between' },
  rideMetaText: { fontSize: SIZES.xs, color: COLORS.textMuted },

  empty: { alignItems: 'center', paddingTop: 40, gap: 10, paddingHorizontal: SIZES.padding },
  emptyTitle: { fontSize: SIZES.xl, fontWeight: '700', color: COLORS.textPrimary },
  emptySubtitle: { fontSize: SIZES.md, color: COLORS.textMuted, textAlign: 'center' },
  bookNowBtn: {
    backgroundColor: COLORS.primary, borderRadius: SIZES.radiusFull,
    paddingVertical: 12, paddingHorizontal: 28, marginTop: 10, ...SHADOWS.small,
  },
  bookNowText: { color: '#fff', fontWeight: '700', fontSize: SIZES.md },
});
