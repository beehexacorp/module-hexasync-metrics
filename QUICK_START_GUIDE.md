## Beehexa_HexaSyncMetrics - Quick Start Guide

### 🎯 What This Module Does

Provides an **admin dashboard + reports** to monitor system health across:
- **Orders** (completion, sync status, age)
- **Products** (inventory, pricing, duplicates)
- **Sync** (errors, failures, performance)

---

### 📦 Installation (3 steps)

```bash
# 1. Enable the module
php bin/magento module:enable Beehexa_HexaSyncMetrics

# 2. Upgrade database & DI
php bin/magento setup:upgrade
php bin/magento setup:di:compile

# 3. Clear cache
php bin/magento cache:flush
```

---

### 🎨 Dashboard Overview

**Location:** Admin > HexaSync Metrics > Dashboard

#### 12 Metric Cards (4x3 Grid)

Each card shows:
```
┌─────────────────────────────────┐
│ orders.incomplete               │  (Code)
│ Orders not completed             │  (Label)
│ 42                              │  (Current Value)
│ ↑ 7d: +5    30d: +12            │  (Trend with direction)
│ ▁▂▃▂▃▃▂▁▂▃▂▂                     │  (Sparkline bars)
└─────────────────────────────────┘
```

**Color Legend:**
- 🟢 **Green** = Healthy (ok)
- 🟡 **Orange** = Warning threshold exceeded
- 🔴 **Red** = Critical threshold exceeded

**Trend Arrows:**
- ↑ Red = **Increasing** (bad for error metrics)
- ↓ Green = **Decreasing** (good for error metrics)
- → Gray = **No change**

---

### 📊 Metric Cards (12 Total)

**Orders** (3)
- Orders not completed
- Orders not synced
- Open orders older than 3 months

**Products** (4)
- Products with negative qty
- Duplicate SKU records
- Products with negative price
- Products at oversold risk

**Sync** (5)
- Sync errors (24h)
- Pending sync tasks
- Failed sync tasks
- Tasks with retry > 3
- Sync success rate (%)

---

### ⚙️ Configuration

**Location:** Stores > Configuration > General > HexaSync Metrics > Dashboard Thresholds

Each metric has **2 thresholds**:
- **Warning**: Yellow card (value >= warn threshold)
- **Critical**: Red card (value >= critical threshold)

**Example:**
```
Orders Not Completed
├─ Warning Threshold: 20
└─ Critical Threshold: 100

If orders = 42 → Yellow (warning)
If orders = 150 → Red (critical)
```

**Scope:** Global (Default) and Website (override per website)

---

### 📋 Report Pages

#### Order Reports
- Orders not completed (count)
- Orders not synced (count)
- Orders open > 3 months (count)

#### Product Reports
- Products with negative qty
- Duplicate SKU products
- Products with negative price
- Products with oversold risk

#### Sync Reports (Detailed)
- Task status breakdown (24h)
- Top error messages
- Top failed profiles
- Top failed action types
- Top failed task names
- Retry distribution (0, 1-2, 3-5, 6+)
- Recent failed tasks (10 latest)

---

### 🔄 Snapshot & Trends

**How it works:**
1. **Daily Cron** captures all 12 metrics at 05:00
2. Stores in `beehexa_hexasync_metric_snapshot` table
3. 30-day history rendered as sparkline bars
4. Trends calculated (baseline vs current)

**Manual Capture (CLI):**
```bash
# Today's snapshot
php bin/magento beehexa:metrics:snapshot:capture

# Specific date (for backfill)
php bin/magento beehexa:metrics:snapshot:capture --date=2026-04-20
```

**Retention:** 400 days (auto-cleaned)

---

### 🖱️ Drill-Down Navigation

Click any metric card → Jump to relevant report section

**Example:**
- "Orders not completed" card → Order Reports page
- "Sync errors" card → Sync Reports > Top Error Messages

---

### 📈 Trend Interpretation

**7d Change Badge Example:**
- `+5` = Metric increased by 5 units in last 7 days (↑ bad for errors)
- `-3` = Metric decreased by 3 units (↓ good for errors)
- `→` = No significant change

**Sparkline Bar Chart:**
- Height = Normalized metric value over last 12 days
- Color = Metric severity (green/orange/red)
- Hover = Tooltip with exact value

---

### 🔧 Customization

**To change thresholds:**
1. Go to: `Stores > Configuration > General > HexaSync Metrics > Dashboard Thresholds`
2. Update warn/critical values per metric
3. Save Configuration
4. **No cache clear needed** (config cached separately)

**To add more metrics:**
1. Add method to relevant `Calculator` class
2. Add field to dashboard card builder
3. Add snapshot field to `MetricsSnapshotManager`
4. Add config threshold fields

---

### 🐛 Troubleshooting

**Cards not showing?**
- Clear cache: `php bin/magento cache:flush`
- Check logs: `var/log/system.log`

**Trends showing "n/a"?**
- Wait 24 hours for first snapshot
- Or manually run: `php bin/magento beehexa:metrics:snapshot:capture`

**Thresholds not working?**
- Check config path: `beehexa_hexasync_metrics/thresholds/[metric_code]`
- Verify scope (Default vs Website)
- Clear cache after changes

**CLI command not found?**
- Run: `php bin/magento setup:di:compile`
- Verify `etc/di.xml` is present

---

### 📚 Key Files

- **Dashboard Logic**: `Block/Adminhtml/Dashboard/Index.php`
- **Trend Calculation**: `Model/MetricsSnapshotManager.php`
- **Dashboard Template**: `view/adminhtml/templates/dashboard/index.phtml`
- **Configuration Form**: `etc/adminhtml/system.xml`
- **Snapshot Table**: `etc/db_schema.xml`

---

### 🎓 Architecture

```
┌─────────────────────────────────────────┐
│        Admin Dashboard Page              │
│  (12 metric cards with trends)           │
└────────────────────┬────────────────────┘
                     │
        ┌────────────┴────────────┬──────────────┐
        │                         │              │
    ┌───▼─────┐          ┌──────▼──┐    ┌─────▼──────┐
    │OrderCalc│          │ProdCalc │    │SyncCalc    │
    └────┬────┘          └────┬───┘    └──────┬─────┘
         │                    │               │
         └────────────────────┴───────────────┘
                              │
                     ┌────────▼────────┐
                     │MetricsCalculator│  (Facade)
                     │   (Delegate)    │
                     └────────┬────────┘
                              │
              ┌───────────────┼───────────────┐
              │               │               │
         ┌────▼────┐   ┌─────▼──────┐  ┌───▼──────┐
         │Dashboard│   │  Reports   │  │Snapshot  │
         │  Block  │   │   Block    │  │ Manager  │
         └────┬────┘   └─────┬──────┘  └───┬──────┘
              │              │             │
         ┌────▼──────────────▼─────────────▼───┐
         │       beehexa_hexasync_log (RO)     │
         │   beehexa_hexasync_metric_snapshot  │
         └──────────────────────────────────────┘
              (MySQL Database)
```

---

### ✅ Success Indicators

After installation, you should see:

1. ✅ Admin menu: `HexaSync Metrics` appears in main menu
2. ✅ Dashboard: 12 colored cards with sparklines
3. ✅ Config: Threshold settings in Stores > Configuration
4. ✅ Reports: Four detailed report pages
5. ✅ CLI: `beehexa:metrics:snapshot:capture` command works
6. ✅ Cron: Daily snapshots recorded in database

---

**Version**: 1.0.0  
**Status**: Production Ready ✅  
**Last Updated**: April 20, 2026

