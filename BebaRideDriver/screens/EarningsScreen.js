import React, { useState, useEffect } from 'react';
import {
  View, Text, StyleSheet, TouchableOpacity,
  StatusBar, ActivityIndicator, FlatList,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { COLORS, SIZES, SHADOWS } from '../constants/theme';
import { fetchEarnings } from '../services/api';

const PERIODS = [
  { key: 'today', label: 'Today' },
  { key: 'week',  label: 'This Week' },
  { key: 'month', label: 'This Month' },
];

export default function EarningsScreen({ route, navigation }) {
  const { driver } = route.params;
  const [period, setPeriod]   = useState('today');
  const [data, setData]       = useState(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => { load(); }, [period]);

  const load = async () => {
    setLoading(true);
    try {
      const res = await fetchEarnings(driver.driver_id, driver.token, period);
      if (res.success) setData(res);
    } catch (e) { /* ignore */ }
    finally { setLoading(false); }
  };

  return (
    <View style={styles.container}>
      <StatusBar barStyle="light-content" />

      {/* Header */}
      <View style={styles.header}>
        <TouchableOpacity onPress={() => navigation.goBack()} style={styles.backBtn}>
          <Ionicons name="arrow-back" size={22} color={COLORS.textPrimary} />
        </TouchableOpacity>
        <Text style={styles.headerTitle}>Earnings</Text>
        <View style={{ width: 36 }} />
      </View>

      {/* Period Tabs */}
      <View style={styles.tabs}>
        {PERIODS.map((p) => (
          <TouchableOpacity
            key={p.key}
            style={[styles.tab, period === p.key && styles.tabActive]}
            onPress={() => setPeriod(p.key)}
          >
            <Text style={[styles.tabText, period === p.key && styles.tabTextActive]}>{p.label}</Text>
          </TouchableOpacity>
        ))}
      </View>

      {loading ? (
        <ActivityIndicator color={COLORS.primary} style={{ marginTop: 40 }} />
      ) : (
        <FlatList
          data={data?.trips || []}
          keyExtractor={(item) => String(item.id)}
          showsVerticalScrollIndicator={false}
          contentContainerStyle={{ paddingBottom: 40 }}
          ListHeaderComponent={() => (
            <>
              {/* Summary Cards */}
              <View style={styles.summaryRow}>
                <View style={styles.summaryCard}>
                  <Ionicons name="wallet" size={28} color={COLORS.primary} style={{ marginBottom: 8 }} />
                  <Text style={styles.summaryValue}>KES {Math.round(data?.summary?.total_earnings || 0).toLocaleString()}</Text>
                  <Text style={styles.summaryLabel}>Total Earned</Text>
                </View>
                <View style={styles.summaryCard}>
                  <Ionicons name="car" size={28} color={COLORS.info} style={{ marginBottom: 8 }} />
                  <Text style={styles.summaryValue}>{data?.summary?.total_trips || 0}</Text>
                  <Text style={styles.summaryLabel}>Trips</Text>
                </View>
              </View>
              <View style={styles.summaryRow}>
                <View style={styles.summaryCard}>
                  <Ionicons name="trending-up" size={28} color={COLORS.warning} style={{ marginBottom: 8 }} />
                  <Text style={styles.summaryValue}>KES {Math.round(data?.summary?.avg_fare || 0).toLocaleString()}</Text>
                  <Text style={styles.summaryLabel}>Avg Fare</Text>
                </View>
                <View style={styles.summaryCard}>
                  <Ionicons name="navigate" size={28} color={COLORS.success} style={{ marginBottom: 8 }} />
                  <Text style={styles.summaryValue}>{(data?.summary?.total_km || 0).toFixed(0)} km</Text>
                  <Text style={styles.summaryLabel}>Distance</Text>
                </View>
              </View>

              <Text style={styles.tripsHeader}>Completed Trips</Text>
            </>
          )}
          ListEmptyComponent={() => (
            <View style={styles.empty}>
              <Ionicons name="car-outline" size={48} color={COLORS.textMuted} />
              <Text style={styles.emptyText}>No completed trips {period === 'today' ? 'today' : 'this period'}</Text>
            </View>
          )}
          renderItem={({ item }) => (
            <View style={styles.tripCard}>
              <View style={styles.tripLeft}>
                <Ionicons name="location-outline" size={14} color={COLORS.success} />
                <View style={styles.tripRoute}>
                  <Text style={styles.tripFrom} numberOfLines={1}>{item.pickup_location}</Text>
                  <Text style={styles.tripTo} numberOfLines={1}>{item.dropoff_location}</Text>
                </View>
              </View>
              <View style={styles.tripRight}>
                <Text style={styles.tripFare}>KES {parseInt(item.total_amount).toLocaleString()}</Text>
                <Text style={styles.tripMeta}>{parseFloat(item.distance_km || 0).toFixed(1)} km</Text>
              </View>
            </View>
          )}
        />
      )}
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

  tabs: {
    flexDirection: 'row', backgroundColor: COLORS.surface,
    paddingHorizontal: SIZES.padding, paddingBottom: 12, gap: 8,
    borderBottomWidth: 1, borderBottomColor: COLORS.border,
  },
  tab: {
    flex: 1, paddingVertical: 8, borderRadius: 10, alignItems: 'center',
    backgroundColor: COLORS.surfaceElevated,
  },
  tabActive: { backgroundColor: COLORS.primary },
  tabText: { fontSize: SIZES.sm, color: COLORS.textMuted, fontWeight: '600' },
  tabTextActive: { color: '#fff' },

  summaryRow: { flexDirection: 'row', gap: 12, paddingHorizontal: SIZES.padding, marginTop: 16 },
  summaryCard: {
    flex: 1, backgroundColor: COLORS.surface, borderRadius: SIZES.radius,
    padding: 16, alignItems: 'center', borderWidth: 1, borderColor: COLORS.border, ...SHADOWS.small,
  },
  summaryValue: { fontSize: SIZES.xl, fontWeight: '800', color: COLORS.textPrimary },
  summaryLabel: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 4 },

  tripsHeader: {
    fontSize: SIZES.base, fontWeight: '700', color: COLORS.textPrimary,
    paddingHorizontal: SIZES.padding, marginTop: 24, marginBottom: 12,
  },
  tripCard: {
    flexDirection: 'row', justifyContent: 'space-between', alignItems: 'center',
    backgroundColor: COLORS.surface, marginHorizontal: SIZES.padding, marginBottom: 8,
    borderRadius: SIZES.radius, padding: 14, borderWidth: 1, borderColor: COLORS.border,
  },
  tripLeft: { flexDirection: 'row', gap: 8, flex: 1, alignItems: 'flex-start' },
  tripRoute: { flex: 1 },
  tripFrom: { fontSize: SIZES.sm, color: COLORS.textPrimary, fontWeight: '600' },
  tripTo: { fontSize: SIZES.sm, color: COLORS.textMuted, marginTop: 2 },
  tripRight: { alignItems: 'flex-end', marginLeft: 10 },
  tripFare: { fontSize: SIZES.md, fontWeight: '700', color: COLORS.primary },
  tripMeta: { fontSize: SIZES.xs, color: COLORS.textMuted, marginTop: 2 },

  empty: { alignItems: 'center', paddingTop: 40, gap: 12 },
  emptyText: { fontSize: SIZES.md, color: COLORS.textMuted },
});
