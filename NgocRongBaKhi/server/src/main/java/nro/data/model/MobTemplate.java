package nro.data.model;

public record MobTemplate(
        int id,
        int type,
        String name,
        int rangeMove,
        int dartType,
        int speed
) {
}
