FROM python:3.12.16-slim AS base
LABEL org.opencontainers.image.authors="Nicolas MOREL" \
      org.opencontainers.description="Small webapp fast deploy"
WORKDIR /
COPY student_age.py .
RUN apt-get update -y && apt-get install -y --no-install-recommends \
    python3-dev \
    libsasl2-dev \
    libldap2-dev \
    libssl-dev \
    gcc \
    build-essential && \
    rm -rf /var/lib/apt/lists/*
COPY requirements.txt .
RUN python -m venv /opt/venv
ENV PATH="/opt/venv/bin:$PATH"
RUN pip install --no-cache-dir -r requirements.txt

FROM python:3.12.16-slim AS runtime
WORKDIR /
RUN apt-get update && apt-get install -y --no-install-recommends \
    libsasl2-dev \
    libldap2-dev \
    && rm -rf /var/lib/apt/lists/*
COPY --from=base /opt/venv /opt/venv
ENV PATH="/opt/venv/bin:$PATH"
COPY student_age.py .
VOLUME /data
EXPOSE 5000
CMD [ "python", "student_age.py" ]