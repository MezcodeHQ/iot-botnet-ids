CREATE TABLE IF NOT EXISTS gateways (
 id BIGSERIAL PRIMARY KEY, gateway_id VARCHAR(64) UNIQUE NOT NULL, ip VARCHAR(64),
 rssi INTEGER DEFAULT 0, free_heap BIGINT DEFAULT 0, sd_ok BOOLEAN DEFAULT FALSE,
 status VARCHAR(20) DEFAULT 'ONLINE', last_seen TIMESTAMPTZ DEFAULT NOW()
);
CREATE TABLE IF NOT EXISTS devices (
 id BIGSERIAL PRIMARY KEY, device_id VARCHAR(64) UNIQUE NOT NULL, ip VARCHAR(64), mac VARCHAR(32),
 temperature NUMERIC(6,2), humidity NUMERIC(6,2), last_seen TIMESTAMPTZ DEFAULT NOW()
);
CREATE TABLE IF NOT EXISTS traffic_metrics (
 id BIGSERIAL PRIMARY KEY, device_id VARCHAR(64) NOT NULL, packet_rate INTEGER DEFAULT 0,
 connection_rate INTEGER DEFAULT 0, outbound_bytes BIGINT DEFAULT 0,
 security_status VARCHAR(20) DEFAULT 'NORMAL', simulation_mode VARCHAR(32) DEFAULT 'NORMAL',
 created_at TIMESTAMPTZ DEFAULT NOW()
);
ALTER TABLE traffic_metrics ADD COLUMN IF NOT EXISTS simulation_mode VARCHAR(32) DEFAULT 'NORMAL';
CREATE TABLE IF NOT EXISTS security_events (
 id BIGSERIAL PRIMARY KEY, gateway_id VARCHAR(64), device_id VARCHAR(64), attack_type VARCHAR(100),
 threat_level VARCHAR(20), description TEXT, packet_rate INTEGER DEFAULT 0,
 connection_rate INTEGER DEFAULT 0, outbound_bytes BIGINT DEFAULT 0,
 created_at TIMESTAMPTZ DEFAULT NOW()
);
CREATE INDEX IF NOT EXISTS idx_metrics_created ON traffic_metrics(created_at DESC);
CREATE INDEX IF NOT EXISTS idx_events_created ON security_events(created_at DESC);
