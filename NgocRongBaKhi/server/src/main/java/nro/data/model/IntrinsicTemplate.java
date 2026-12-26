package nro.data.model;

public record IntrinsicTemplate(
        int id,
        String name,
        int paramFrom,
        int paramTo,
        int icon,
        int gender
) {
}
