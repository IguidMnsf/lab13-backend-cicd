FROM maven:3.9-eclipse-temurin-21 AS build
WORKDIR /app
COPY pom.xml .
RUN mvn -B dependency:go-offline
COPY src src
RUN mvn -B package -DskipTests \
    && gzip -9 -c target/lab3-jpa-1.0.0.jar > /tmp/app.jar.gz

FROM eclipse-temurin:21-jdk-alpine AS jre
RUN jlink --add-modules java.base,java.logging,java.naming,java.sql,java.management,java.instrument,java.security.jgss,java.xml,jdk.unsupported,java.desktop,java.net.http,jdk.crypto.ec,java.rmi,jdk.management,java.scripting \
    --strip-debug --no-header-files --no-man-pages --compress=zip-9 --output /opt/jre

FROM alpine:3.22
RUN apk add --no-cache libstdc++ libgcc zlib ca-certificates \
    && addgroup -S app && adduser -S app -G app
WORKDIR /app
COPY --from=jre /opt/jre /opt/jre
COPY --from=build /tmp/app.jar.gz app.jar.gz
USER app
EXPOSE 8080
ENTRYPOINT ["sh", "-c", "rm -f /tmp/lab11-app.jar && gzip -dc /app/app.jar.gz > /tmp/lab11-app.jar && exec /opt/jre/bin/java -jar /tmp/lab11-app.jar"]
