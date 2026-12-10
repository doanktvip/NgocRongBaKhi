package nro.repositories;

import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.Timestamp;
import java.util.HexFormat;
import javax.crypto.SecretKeyFactory;
import javax.crypto.spec.PBEKeySpec;
import nro.data.LocalManager;
import nro.data.LocalResultSet;
import nro.repositories.interfaces.IAccountRepository;
import nro.utils.Logger;

/**
 * Repository chuyên trách quản lý dữ liệu bảng `account` trong MySQL (`nrobakhi_common`).
 * Thuần tầng Persistence: chỉ nhận/trả dữ liệu nguyên thủy hoặc AccountRecord,
 * không phụ thuộc Player, MySession hay ServerManager.
 */
public class AccountRepository implements IAccountRepository {

    public record AccountRecord(
            int id,
            boolean isAdmin,
            long lastTimeLogout,
            boolean active,
            int hongNgoc,
            int vnd,
            int tongnap,
            long lastTimeLogin,
            long createTime,
            boolean banned,
            int serverLogin,
            String pinHash,
            boolean pinUnlocked
    ) {}

    private static final AccountRepository INSTANCE = new AccountRepository();
    private static final String PBKDF2_PREFIX = "pbkdf2$";

    private AccountRepository() {
    }

    public static AccountRepository gI() {
        return INSTANCE;
    }

    public boolean verifyPin(String rawPin, String storedPinHash) {
        if (rawPin == null || storedPinHash == null || storedPinHash.isEmpty()) {
            return false;
        }
        return verifyPassword(rawPin, storedPinHash);
    }

    public boolean verifyPasswordById(int accountId, String rawPassword) {
        if (accountId <= 0 || rawPassword == null) {
            return false;
        }
        LocalResultSet rs = null;
        try {
            rs = LocalManager.executeCommonQuery("SELECT password FROM account WHERE id = ? LIMIT 1", accountId);
            if (!rs.first()) {
                return false;
            }
            return verifyPassword(rawPassword, rs.getString("password"));
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi verifyPasswordById accountId=" + accountId);
            return false;
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }
    }

    public void updatePinUnlocked(int accountId, boolean unlocked) {
        if (accountId <= 0) {
            return;
        }
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET pin_unlocked = ? WHERE id = ?",
                    unlocked ? 1 : 0,
                    accountId
            );
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi updatePinUnlocked accountId=" + accountId);
        }
    }

    public AccountRecord findByCredentials(String username, String password) {
        LocalResultSet rs = null;
        try {
            String sql = "SELECT id, password, is_admin, last_time_logout, active, hong_ngoc, vnd, tongnap, "
                    + "last_time_login, create_time, ban, server_login, pin, pin_unlocked FROM account WHERE username = ? LIMIT 1";
            rs = LocalManager.executeCommonQuery(sql, username);
            if (!rs.first()) {
                return null;
            }
            String storedPassword = rs.getString("password");
            if (!verifyPassword(password, storedPassword)) {
                return null;
            }
            Timestamp logoutTs = rs.getTimestamp("last_time_logout");
            Timestamp loginTs = rs.getTimestamp("last_time_login");
            Timestamp createTs = rs.getTimestamp("create_time");
            return new AccountRecord(
                    rs.getInt("id"),
                    rs.getBoolean("is_admin"),
                    logoutTs != null ? logoutTs.getTime() : 0L,
                    rs.getBoolean("active"),
                    rs.getInt("hong_ngoc"),
                    rs.getInt("vnd"),
                    rs.getInt("tongnap"),
                    loginTs != null ? loginTs.getTime() : 0L,
                    createTs != null ? createTs.getTime() : System.currentTimeMillis(),
                    rs.getBoolean("ban"),
                    rs.getInt("server_login"),
                    rs.getString("pin"),
                    rs.getBoolean("pin_unlocked")
            );
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi findByCredentials username=" + username);
            return null;
        } finally {
            if (rs != null) {
                rs.dispose();
            }
        }
    }

    private static boolean verifyPassword(String inputPassword, String storedPassword) {
        if (inputPassword == null || storedPassword == null) {
            return false;
        }
        if (storedPassword.startsWith(PBKDF2_PREFIX)) {
            String[] parts = storedPassword.split("\\$");
            if (parts.length != 4) {
                return false;
            }
            try {
                int iterations = Integer.parseInt(parts[1]);
                byte[] saltBytes = parts[2].getBytes(StandardCharsets.UTF_8);
                byte[] expectedHash = HexFormat.of().parseHex(parts[3]);
                PBEKeySpec spec = new PBEKeySpec(inputPassword.toCharArray(), saltBytes, iterations, expectedHash.length * 8);
                SecretKeyFactory skf = SecretKeyFactory.getInstance("PBKDF2WithHmacSHA256");
                byte[] computedHash = skf.generateSecret(spec).getEncoded();
                return MessageDigest.isEqual(expectedHash, computedHash);
            } catch (Exception e) {
                Logger.logException(AccountRepository.class, e, "Loi xac thuc PBKDF2");
                return false;
            }
        }
        return MessageDigest.isEqual(
                storedPassword.getBytes(StandardCharsets.UTF_8),
                inputPassword.getBytes(StandardCharsets.UTF_8)
        );
    }

    public boolean updatePassword(int accountId, String username, String newPassword) {
        if (accountId <= 0 || newPassword == null) {
            return false;
        }
        try {
            int updated = LocalManager.executeCommonUpdate(
                    "UPDATE account SET password = ? WHERE id = ? AND username = ?",
                    newPassword, accountId, username);
            return updated > 0;
        } catch (Exception ex) {
            Logger.logException(AccountRepository.class, ex, "Loi updatePassword accountId=" + accountId);
            return false;
        }
    }

    public void updateLastTimeLogout(int accountId) {
        if (accountId <= 0) {
            return;
        }
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET last_time_logout = ?, server_login = -1, pin_unlocked = 0 WHERE id = ?",
                    new Timestamp(System.currentTimeMillis()), accountId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi updateLastTimeLogout accountId=" + accountId);
        }
    }

    public void updateLastTimeLogin(int accountId, String ipAddress, int serverId) {
        if (accountId <= 0) {
            return;
        }
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET last_time_login = ?, ip_address = ?, server_login = ? WHERE id = ?",
                    new Timestamp(System.currentTimeMillis()), ipAddress, serverId, accountId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi updateLastTimeLogin accountId=" + accountId);
        }
    }

    public void resetServerLoginOnBoot(int serverId) {
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET server_login = -1 WHERE server_login = ?",
                    serverId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi resetServerLoginOnBoot serverId=" + serverId);
        }
    }

    public void banAccount(int accountId, String username) {
        if (accountId <= 0) {
            return;
        }
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET ban = 1 WHERE id = ? AND username = ?",
                    accountId, username);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi banAccount accountId=" + accountId);
        }
    }

    public void unbanAccount(int accountId, String username) {
        if (accountId <= 0) {
            return;
        }
        try {
            LocalManager.executeCommonUpdate(
                    "UPDATE account SET ban = 0 WHERE id = ? AND username = ?",
                    accountId, username);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi unbanAccount accountId=" + accountId);
        }
    }

    @Override
    public boolean subVnd(int accountId, int amount) {
        if (accountId <= 0 || amount <= 0) {
            return false;
        }
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE account SET vnd = vnd - ? WHERE id = ? AND vnd >= ?")) {
            ps.setInt(1, amount);
            ps.setInt(2, accountId);
            ps.setInt(3, amount);
            return ps.executeUpdate() > 0;
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi subVnd accountId=" + accountId);
            return false;
        }
    }

    @Override
    public boolean buyMembership(int accountId, int amount) {
        if (accountId <= 0 || amount <= 0) {
            return false;
        }
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE account SET vnd = vnd - ?, active = 1 WHERE id = ? AND vnd >= ?")) {
            ps.setInt(1, amount);
            ps.setInt(2, accountId);
            ps.setInt(3, amount);
            return ps.executeUpdate() > 0;
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi buyMembership accountId=" + accountId);
            return false;
        }
    }

    @Override
    public boolean checkLogout(Connection con, int accountId) {
        if (con == null || accountId <= 0) {
            return false;
        }
        long lastTimeLogout = 0;
        long lastTimeLogin = 0;
        try (PreparedStatement ps = con.prepareStatement("SELECT last_time_logout, last_time_login FROM account WHERE id = ? LIMIT 1")) {
            ps.setInt(1, accountId);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    Timestamp logoutTs = rs.getTimestamp("last_time_logout");
                    Timestamp loginTs = rs.getTimestamp("last_time_login");
                    lastTimeLogout = logoutTs != null ? logoutTs.getTime() : 0;
                    lastTimeLogin = loginTs != null ? loginTs.getTime() : 0;
                }
            }
        } catch (Exception e) {
            return false;
        }
        return lastTimeLogout > lastTimeLogin;
    }

    @Override
    public boolean checkLogout(int accountId) {
        if (accountId <= 0) {
            return false;
        }
        try (Connection con = LocalManager.getCommonConnection()) {
            return checkLogout(con, accountId);
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi checkLogout accountId=" + accountId);
            return false;
        }
    }

    public boolean adjustVnd(int accountId, int delta) {
        if (accountId <= 0 || delta == 0) {
            return false;
        }
        try (Connection con = LocalManager.getCommonConnection()) {
            boolean autoCommit = con.getAutoCommit();
            con.setAutoCommit(false);
            try {
                int currentVnd;
                try (PreparedStatement ps = con.prepareStatement("SELECT vnd FROM account WHERE id = ? LIMIT 1 FOR UPDATE")) {
                    ps.setInt(1, accountId);
                    try (ResultSet rs = ps.executeQuery()) {
                        if (!rs.next()) {
                            con.rollback();
                            return false;
                        }
                        currentVnd = rs.getInt("vnd");
                    }
                }
                int nextVnd = currentVnd + delta;
                if (nextVnd < 0) {
                    con.rollback();
                    return false;
                }
                try (PreparedStatement ups = con.prepareStatement("UPDATE account SET vnd = ? WHERE id = ?")) {
                    ups.setInt(1, nextVnd);
                    ups.setInt(2, accountId);
                    int updated = ups.executeUpdate();
                    con.commit();
                    return updated > 0;
                }
            } catch (Exception ex) {
                con.rollback();
                Logger.logException(AccountRepository.class, ex, "Loi adjustVnd accountId=" + accountId);
                return false;
            } finally {
                con.setAutoCommit(autoCommit);
            }
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi ket noi adjustVnd");
            return false;
        }
    }

    public boolean updateActiveStatus(int accountId, int active) {
        if (accountId <= 0) {
            return false;
        }
        int normalized = active == 1 ? 1 : 0;
        try (Connection con = LocalManager.getCommonConnection();
             PreparedStatement ps = con.prepareStatement("UPDATE account SET active = ? WHERE id = ?")) {
            ps.setInt(1, normalized);
            ps.setInt(2, accountId);
            return ps.executeUpdate() > 0;
        } catch (Exception e) {
            Logger.logException(AccountRepository.class, e, "Loi updateActiveStatus accountId=" + accountId);
            return false;
        }
    }
}