#!/bin/bash

# Beehexa_HexaSyncMetrics - Sample Data Import Script
# This script loads sample metrics data into the database
# Allows you to test and review the dashboard with real-looking data

# Configuration
DB_HOST="localhost"
DB_USER="root"
DB_PASSWORD="mysql"
DB_PORT="3306"
DB_NAME="magento2"  # Default Magento database name - adjust if different

# Colors for output
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${BLUE}=========================================${NC}"
echo -e "${BLUE}HexaSyncMetrics Sample Data Importer${NC}"
echo -e "${BLUE}=========================================${NC}\n"

# Check if database connection is possible
echo -e "${BLUE}[1/3] Checking database connection...${NC}"
mysql -h $DB_HOST -u $DB_USER -p$DB_PASSWORD -P $DB_PORT -e "SELECT 1;" 2>/dev/null
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Database connection successful${NC}\n"
else
    echo -e "${RED}✗ Cannot connect to database${NC}"
    echo -e "${YELLOW}Please verify connection details:${NC}"
    echo "  Host: $DB_HOST"
    echo "  User: $DB_USER"
    echo "  Port: $DB_PORT"
    exit 1
fi

# Import SQL file
echo -e "${BLUE}[2/3] Importing sample data...${NC}"

SCRIPT_DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
SQL_FILE="$SCRIPT_DIR/sample-data.sql"

if [ ! -f "$SQL_FILE" ]; then
    echo -e "${RED}✗ SQL file not found: $SQL_FILE${NC}"
    exit 1
fi

# Execute SQL file - find Magento database name from config
MAGENTO_DB=$(grep -o "'db'\].*'dbname'.*'[^']*'" "$SCRIPT_DIR/../../../etc/env.php" 2>/dev/null | grep -o "'[^']*'$" | tr -d "'")
if [ -z "$MAGENTO_DB" ]; then
    MAGENTO_DB="magento2"  # Fallback to default
fi

mysql -h $DB_HOST -u $DB_USER -p$DB_PASSWORD -P $DB_PORT "$MAGENTO_DB" < "$SQL_FILE" 2>/dev/null
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Sample data imported successfully${NC}\n"
else
    echo -e "${RED}✗ Failed to import sample data${NC}"
    exit 1
fi

# Verify import
echo -e "${BLUE}[3/3] Verifying imported data...${NC}"
RECORD_COUNT=$(mysql -h $DB_HOST -u $DB_USER -p$DB_PASSWORD -P $DB_PORT "$MAGENTO_DB" -N -e "SELECT COUNT(*) FROM beehexa_hexasync_metric_snapshot;" 2>/dev/null)
DATE_RANGE=$(mysql -h $DB_HOST -u $DB_USER -p$DB_PASSWORD -P $DB_PORT "$MAGENTO_DB" -N -e "SELECT CONCAT(MIN(snapshot_date), ' to ', MAX(snapshot_date)) FROM beehexa_hexasync_metric_snapshot;" 2>/dev/null)
METRICS_COUNT=$(mysql -h $DB_HOST -u $DB_USER -p$DB_PASSWORD -P $DB_PORT "$MAGENTO_DB" -N -e "SELECT COUNT(DISTINCT metric_code) FROM beehexa_hexasync_metric_snapshot;" 2>/dev/null)

if [ -n "$RECORD_COUNT" ] && [ "$RECORD_COUNT" -gt 0 ]; then
    echo -e "${GREEN}✓ Data verification successful${NC}"
    echo ""
    echo -e "${GREEN}Import Summary:${NC}"
    echo "  Total Records: $RECORD_COUNT"
    echo "  Date Range: $DATE_RANGE"
    echo "  Unique Metrics: $METRICS_COUNT"
    echo ""
else
    echo -e "${YELLOW}⚠ No data found after import${NC}"
fi

echo -e "${GREEN}=========================================${NC}"
echo -e "${GREEN}Import Complete!${NC}"
echo -e "${GREEN}=========================================${NC}"
echo ""
echo "Next steps:"
echo "1. Clear Magento cache: php bin/magento cache:flush"
echo "2. Navigate to: Admin > HexaSync Metrics > Dashboard"
echo "3. You should see:"
echo "   - 12 metric cards with current values"
echo "   - Trend sparkline charts (30 days of data)"
echo "   - Trend direction arrows (↑/↓/→)"
echo "   - 7d & 30d change badges"
echo "4. Check Reports pages for detailed data"
echo ""

