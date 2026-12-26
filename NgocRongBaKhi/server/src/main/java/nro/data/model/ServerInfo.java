package nro.data.model;

public record ServerInfo(
        int id,
        String name,
        String ip,
        int port,
        String adminApiHost,
        int adminApiPort,
        String dbHost,
        int dbPort,
        String dbName,
        String dbUser,
        String dbPass,
        int expRate,
        int maxPlayer,
        boolean active,
        boolean maintenance,
        int sortOrder
) {
}
