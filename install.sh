#!/bin/bash
# Beehexa_HexaSyncMetrics - Installation & Verification Script

echo "=========================================="
echo "HexaSyncMetrics Installation & Setup"
echo "=========================================="
echo ""

# Colors for output
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Step 1: Enable Module
echo -e "${BLUE}[1/5] Enabling Beehexa_HexaSyncMetrics module...${NC}"
php bin/magento module:enable Beehexa_HexaSyncMetrics
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Module enabled${NC}\n"
else
    echo -e "${YELLOW}✗ Failed to enable module${NC}\n"
    exit 1
fi

# Step 2: Setup Upgrade (Database + DI)
echo -e "${BLUE}[2/5] Running setup:upgrade (creates snapshot table)...${NC}"
php bin/magento setup:upgrade
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Setup upgrade completed${NC}\n"
else
    echo -e "${YELLOW}✗ Setup upgrade failed${NC}\n"
    exit 1
fi

# Step 3: DI Compilation
echo -e "${BLUE}[3/5] Compiling dependency injection...${NC}"
php bin/magento setup:di:compile
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ DI compilation completed${NC}\n"
else
    echo -e "${YELLOW}✗ DI compilation failed${NC}\n"
    exit 1
fi

# Step 4: Cache Flush
echo -e "${BLUE}[4/5] Flushing and cleaning cache...${NC}"
php bin/magento cache:flush
php bin/magento cache:clean
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Cache cleared${NC}\n"
else
    echo -e "${YELLOW}✗ Cache clear failed${NC}\n"
    exit 1
fi

# Step 5: Test CLI Command
echo -e "${BLUE}[5/5] Testing CLI snapshot command...${NC}"
php bin/magento beehexa:metrics:snapshot:capture
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ First snapshot captured${NC}\n"
else
    echo -e "${YELLOW}✗ Snapshot capture failed (non-blocking)${NC}\n"
fi

# Final Summary
echo "=========================================="
echo -e "${GREEN}Installation Complete!${NC}"
echo "=========================================="
echo ""
echo "Next steps:"
echo "1. Navigate to: HexaSync Metrics > Dashboard"
echo "2. Configure thresholds at:"
echo "   Stores > Configuration > General > HexaSync Metrics > Dashboard Thresholds"
echo "3. Test CLI command (daily snapshots):"
echo "   php bin/magento beehexa:metrics:snapshot:capture"
echo ""
echo "For more info, see:"
echo "- README.md"
echo "- QUICK_START_GUIDE.md"
echo "- DEPLOYMENT_CHECKLIST.md"
echo ""

