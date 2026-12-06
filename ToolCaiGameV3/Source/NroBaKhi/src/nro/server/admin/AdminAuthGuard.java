package nro.server.admin;

import com.sun.net.httpserver.Headers;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.util.HexFormat;
import javax.crypto.Mac;
import javax.crypto.spec.SecretKeySpec;
import nro.server.Manager;

/**
 * Xác thực request vào LocalAdminApi bằng Secret, Timestamp (±30s) và HMAC-SHA256.
 */
public final class AdminAuthGuard {

    private static final long MAX_DRIFT_SECONDS = 30L;

    private AdminAuthGuard() {
    }

    public static AuthResult verify(Headers headers, String rawBody) {
        String expectedSecret = Manager.ADMIN_API_SECRET;
        if (expectedSecret == null || expectedSecret.isEmpty() || "CHANGE_ME_STRONG_SECRET_64_HEX".equals(expectedSecret)) {
            return AuthResult.fail(403, "ADMIN_API_SECRET_NOT_CONFIGURED");
        }

        String providedSecret = headers.getFirst("X-Admin-Secret");
        if (providedSecret == null
                || !MessageDigest.isEqual(
                        expectedSecret.getBytes(StandardCharsets.UTF_8),
                        providedSecret.getBytes(StandardCharsets.UTF_8))) {
            return AuthResult.fail(401, "INVALID_ADMIN_SECRET");
        }

        String tsHeader = headers.getFirst("X-Admin-Timestamp");
        if (tsHeader == null || tsHeader.isEmpty()) {
            return AuthResult.fail(401, "MISSING_TIMESTAMP");
        }
        long timestamp;
        try {
            timestamp = Long.parseLong(tsHeader.trim());
        } catch (NumberFormatException e) {
            return AuthResult.fail(401, "INVALID_TIMESTAMP");
        }

        long now = System.currentTimeMillis() / 1000L;
        if (Math.abs(now - timestamp) > MAX_DRIFT_SECONDS) {
            return AuthResult.fail(401, "TIMESTAMP_EXPIRED");
        }

        String providedSig = headers.getFirst("X-Admin-Signature");
        if (providedSig == null || providedSig.isEmpty()) {
            return AuthResult.fail(401, "MISSING_SIGNATURE");
        }

        String expectedSig = hmacSha256Hex(expectedSecret, timestamp + "." + (rawBody != null ? rawBody : ""));
        if (expectedSig == null
                || !MessageDigest.isEqual(
                        expectedSig.toLowerCase().getBytes(StandardCharsets.UTF_8),
                        providedSig.trim().toLowerCase().getBytes(StandardCharsets.UTF_8))) {
            return AuthResult.fail(403, "INVALID_SIGNATURE");
        }

        return AuthResult.ok();
    }

    private static String hmacSha256Hex(String secret, String payload) {
        try {
            Mac mac = Mac.getInstance("HmacSHA256");
            mac.init(new SecretKeySpec(secret.getBytes(StandardCharsets.UTF_8), "HmacSHA256"));
            byte[] digest = mac.doFinal(payload.getBytes(StandardCharsets.UTF_8));
            return HexFormat.of().formatHex(digest);
        } catch (Exception e) {
            return null;
        }
    }

    public static final class AuthResult {
        public final boolean allowed;
        public final int httpCode;
        public final String message;

        private AuthResult(boolean allowed, int httpCode, String message) {
            this.allowed = allowed;
            this.httpCode = httpCode;
            this.message = message;
        }

        public static AuthResult ok() {
            return new AuthResult(true, 200, "OK");
        }

        public static AuthResult fail(int httpCode, String message) {
            return new AuthResult(false, httpCode, message);
        }
    }
}
