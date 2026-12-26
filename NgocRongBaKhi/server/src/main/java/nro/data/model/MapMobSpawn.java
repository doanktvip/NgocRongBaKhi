package nro.data.model;

import java.math.BigDecimal;

public record MapMobSpawn(
        int id,
        int mapId,
        int mobId,
        int level,
        long hp,
        Long dame,
        int def,
        int dodge,
        String damageMode,
        BigDecimal damageCapValue,
        int x,
        int y,
        Integer respawnMs,
        boolean active,
        int sortOrder
) {
}
